<?php
// Caffinity API entry point (original api.php):
require_once __DIR__ . '/controllers/ApiController.php';
handleApiRequest();
?>

/* The frontend saveData() calls api.php?action=save.
   ApiController.php authenticates the user, checks CSRF, and calls
   saveCollection(...), which routes order/menu data to the model functions.
   This is a reference snippet, not a replacement for the full API file. */
