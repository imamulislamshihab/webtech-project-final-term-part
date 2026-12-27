<?php
/**
 * Kitchen-related backend functions extracted from Caffinity/models/AppModel.php.
 * These functions depend on shared model helpers and an existing MySQLi connection.
 */

function saveMenuItems(mysqli $conn, array $submitted, string $role): array
{
    $current = getMenuItems($conn);
    if ($role === 'admin' && !$submitted) {
        throw new RuntimeException('The menu cannot be empty.');
    }
    $currentById = [];
    foreach ($current as $item) $currentById[(string)$item['id']] = $item;
    $submittedById = [];

    if ($role === 'kitchen') {
        foreach ($submitted as $item) {
            if (!is_array($item)) continue;
            $id = validatedInt($item['id'] ?? null, 1, PHP_INT_MAX, 'Invalid menu item ID.');
            if (!isset($currentById[(string)$id])) continue;
            $available = !empty($item['available']) ? 1 : 0;
            $stmt = mysqli_prepare($conn, 'UPDATE menu_items SET available = ? WHERE id = ?');
            $idValue = (string)$id;
            mysqli_stmt_bind_param($stmt, 'is', $available, $idValue);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        return getMenuItems($conn);
    }

    foreach ($submitted as $item) {
        if (!is_array($item)) throw new RuntimeException('Invalid menu item data.');
        $id = validatedInt($item['id'] ?? null, 1, PHP_INT_MAX, 'Invalid menu item ID.');
        $name = cleanText($item['name'] ?? '', 100);
        $category = cleanText($item['category'] ?? '', 80);
        $description = cleanText($item['description'] ?? '', 1000);
        $priceInput = $item['price'] ?? '';
        $price = is_numeric($priceInput) ? (float)$priceInput : 0.0;
        $image = cleanText($item['image'] ?? '', 500);
        $available = !empty($item['available']) ? 1 : 0;
        if ($id <= 0 || $name === '' || $category === '' || $description === '' || !is_finite($price) || $price <= 0) {
            throw new RuntimeException('Each menu item needs a name, category, description and a price greater than zero.');
        }
        if ($image !== '') {
            $imageScheme = strtolower((string)parse_url($image, PHP_URL_SCHEME));
            if (!filter_var($image, FILTER_VALIDATE_URL) || !in_array($imageScheme, ['http', 'https'], true)) {
                throw new RuntimeException('Menu item photo URL must be a valid HTTP or HTTPS URL.');
            }
        }
        $categoryStmt = mysqli_prepare($conn, 'SELECT name FROM categories WHERE name = ?');
        mysqli_stmt_bind_param($categoryStmt, 's', $category);
        mysqli_stmt_execute($categoryStmt);
        $categoryResult = mysqli_stmt_get_result($categoryStmt);
        $categoryExists = mysqli_fetch_assoc($categoryResult);
        mysqli_stmt_close($categoryStmt);
        if (!$categoryExists) throw new RuntimeException('Choose an existing menu category.');

        $stmt = mysqli_prepare($conn, 'INSERT INTO menu_items (id, name, category, description, price, available, image) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name), category = VALUES(category), description = VALUES(description), price = VALUES(price), available = VALUES(available), image = VALUES(image)');
        $idValue = (string)$id;
        mysqli_stmt_bind_param($stmt, 'ssssdis', $idValue, $name, $category, $description, $price, $available, $image);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $submittedById[(string)$id] = true;
    }

    foreach ($current as $old) {
        if (!isset($submittedById[(string)$old['id']])) {
            $id = (int)$old['id'];
            $stmt = mysqli_prepare($conn, 'DELETE FROM menu_items WHERE id = ?');
            $idValue = (string)$id;
            mysqli_stmt_bind_param($stmt, 's', $idValue);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    return getMenuItems($conn);
}

function saveOrders(mysqli $conn, array $user, array $submitted): array
{
    foreach ($submitted as $order) {
        if (!is_array($order)) continue;
        $id = validatedInt($order['id'] ?? null, 1, PHP_INT_MAX, 'Invalid order ID.');
        $old = getOrderById($conn, $id);

        if (!$old) {
            if ($user['role'] === 'customer') {
                saveNewOrder($conn, $user, $order);
            }
            continue;
        }

        $oldStatus = $old['status'];
        if ($user['role'] === 'customer') {
            if ((int)$old['customer_id'] === (int)$user['id'] && $oldStatus === 'Ready' && $old['order_type'] !== 'delivery' && ($order['status'] ?? '') === 'Received') {
                $stmt = mysqli_prepare($conn, "UPDATE orders SET status = 'Received' WHERE id = ? AND status = 'Ready'");
                $idValue = (string)$id;
                mysqli_stmt_bind_param($stmt, 's', $idValue);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } elseif ($user['role'] === 'kitchen') {
            $newStatus = (string)($order['status'] ?? $oldStatus);
            $prepTime = validatedInt($order['prepTime'] ?? $old['prep_time'], 1, 240, 'Preparation time must be between 1 and 240 minutes.');
            $allowed = ($oldStatus === 'New' && $newStatus === 'Preparing') || ($oldStatus === 'Preparing' && $newStatus === 'Ready') || $newStatus === $oldStatus;
            if ($prepTime >= 1 && $prepTime <= 240 && $allowed) {
                $stmt = mysqli_prepare($conn, 'UPDATE orders SET status = ?, prep_time = ? WHERE id = ? AND status = ?');
                $idValue = (string)$id;
                mysqli_stmt_bind_param($stmt, 'siss', $newStatus, $prepTime, $idValue, $oldStatus);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } elseif ($user['role'] === 'admin') {
            $riderId = isset($order['riderId']) && $order['riderId'] !== '' ? validatedInt($order['riderId'], 1, PHP_INT_MAX, 'Invalid rider ID.') : 0;
            if ($old['order_type'] === 'delivery' && $oldStatus === 'Ready' && $riderId > 0) {
                $riderStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? AND role = 'rider' AND active = 1");
                mysqli_stmt_bind_param($riderStmt, 'i', $riderId);
                mysqli_stmt_execute($riderStmt);
                $riderResult = mysqli_stmt_get_result($riderStmt);
                $rider = mysqli_fetch_assoc($riderResult);
                mysqli_stmt_close($riderStmt);
                if ($rider) {
                    $stmt = mysqli_prepare($conn, 'UPDATE orders SET rider_id = ? WHERE id = ? AND status = \'Ready\'');
                    $idValue = (string)$id;
                    mysqli_stmt_bind_param($stmt, 'is', $riderId, $idValue);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        } elseif ($user['role'] === 'rider' && (int)$old['rider_id'] === (int)$user['id']) {
            $newStatus = (string)($order['status'] ?? $oldStatus);
            $newCash = !empty($order['cashCollected']) ? 1 : 0;
            $allowed = ($oldStatus === 'Ready' && $newStatus === 'Picked Up') ||
                ($oldStatus === 'Picked Up' && $newStatus === 'Out for Delivery') ||
                ($oldStatus === 'Out for Delivery' && $newStatus === 'Delivered') || $newStatus === $oldStatus;
            if ($allowed) {
                if ($newStatus === 'Delivered') {
                    $deliveredAt = date('Y-m-d H:i:s');
                    $stmt = mysqli_prepare($conn, 'UPDATE orders SET status = ?, delivered_at = ? WHERE id = ? AND rider_id = ?');
                    $idValue = (string)$id;
                    mysqli_stmt_bind_param($stmt, 'sssi', $newStatus, $deliveredAt, $idValue, $user['id']);
                } else {
                    $stmt = mysqli_prepare($conn, 'UPDATE orders SET status = ? WHERE id = ? AND rider_id = ?');
                    $idValue = (string)$id;
                    mysqli_stmt_bind_param($stmt, 'ssi', $newStatus, $idValue, $user['id']);
                }
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            if ($oldStatus === 'Delivered' && $old['payment_method'] === 'Cash on Delivery' && $newCash === 1) {
                $stmt = mysqli_prepare($conn, 'UPDATE orders SET cash_collected = 1 WHERE id = ? AND rider_id = ?');
                $idValue = (string)$id;
                mysqli_stmt_bind_param($stmt, 'si', $idValue, $user['id']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }
    return getOrders($conn, $user);
}

