// Shared functions from the main Caffinity script.js required by kitchen features.
// These are excerpts; the full project also defines other shared state and functions.

function readData(key, defaultValue) {
    return Object.prototype.hasOwnProperty.call(caffinityState, key) ? caffinityState[key] : defaultValue;
}

async function apiRequest(action, payload, useFormData) {
    const options = {
        method: "POST",
        headers: { "X-CSRF-Token": window.CAFFINITY_CSRF || "" }
    };
    if (useFormData) {
        options.body = payload;
    } else {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(payload || {});
    }

    const response = await fetch("api.php?action=" + encodeURIComponent(action), options);
    let result;
    try {
        result = await response.json();
    } catch (error) {
        throw new Error("The server returned an unexpected response. Check the PHP error log.");
    }
    if (!response.ok || !result.ok) {
        throw new Error(result.message || "The request could not be completed.");
    }
    if (result.csrf) window.CAFFINITY_CSRF = result.csrf;
    return result;
}

function apiRequest(action, payload, useFormData) {
    const options = {
        method: "POST",
        headers: { "X-CSRF-Token": window.CAFFINITY_CSRF || "" }
    };
    if (useFormData) {
        options.body = payload;
    } else {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(payload || {});
    }

    const response = await fetch("api.php?action=" + encodeURIComponent(action), options);
    let result;
    try {
        result = await response.json();
    } catch (error) {
        throw new Error("The server returned an unexpected response. Check the PHP error log.");
    }
    if (!response.ok || !result.ok) {
        throw new Error(result.message || "The request could not be completed.");
    }
    if (result.csrf) window.CAFFINITY_CSRF = result.csrf;
    return result;
}

function saveData(key, value) {
    if (key.indexOf("caffinity_cart_") === 0) return Promise.resolve();
    caffinityState[key] = value;
    const snapshot = JSON.parse(JSON.stringify(value));
    dataWriteQueue = dataWriteQueue.then(async function () {
        const result = await apiRequest("save", { key: key, data: snapshot });
        caffinityState[key] = result.data;
    }).catch(function (error) {
        console.error("Caffinity save failed:", error);
        alert(error.message + " Your page will reload to restore the latest saved data.");
        window.location.reload();
    });
    return dataWriteQueue;
}

function escapeText(value) {
    return String(value === undefined || value === null ? "" : value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function getItems() { return readData("caffinity_items", []); }

function getOrders() { return readData("caffinity_orders", []); }

function setItems(data) { return saveData("caffinity_items", data); }

function setOrders(data) { return saveData("caffinity_orders", data); }

