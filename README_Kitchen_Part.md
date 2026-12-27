# Caffinity — Kitchen Staff Part

This ZIP contains the Kitchen Dashboard code separated into individual files, extracted from the uploaded Caffinity project. The code is source-based, not rewritten.

## Files

1. `01_kitchen_dashboard.html` — Kitchen dashboard HTML structure from `views/dashboard.php`.
2. `02_kitchen_frontend.js` — Kitchen role visibility, rendering functions, and the three kitchen button-action branches from `script.js`.
3. `03_shared_frontend_helpers.js` — Shared data/API helpers used by the kitchen JavaScript.
4. `04_kitchen_backend_functions.php` — Full `saveMenuItems()` and `saveOrders()` model functions, including other role branches where they are part of the same original functions.
5. `05_api_flow_reference.php` — Small reference showing the API entry point and explaining the save request flow.

## Important integration notes

- These are separated learning/reference files, not a standalone runnable website.
- In the original project, the HTML is inside `views/dashboard.php`, frontend code is inside `script.js`, backend functions are inside `models/AppModel.php`, and the API controller is `controllers/ApiController.php`.
- The kitchen action branches in `02_kitchen_frontend.js` belong inside the existing `document.addEventListener("click", async function (event) { ... })` listener. Do not add a second listener without checking the original project.
- `03_shared_frontend_helpers.js` is only a set of shared helper excerpts. The full application also defines global state and other functions.
- The PHP functions rely on existing model helpers, database schema, authentication/role checks, and a MySQLi connection. They are not meant to be executed alone.
- The original CSS uses shared `.panel`, `.role-panel`, `.muted`, `.table-wrap`, and button styles from `style.css`; no separate kitchen-only stylesheet exists in the uploaded project.

## Kitchen workflow

- Orders shown: `New`, `Preparing`, and `Ready`.
- Allowed kitchen status progression: `New` → `Preparing` → `Ready`.
- Preparation time is validated in the backend between 1 and 240 minutes.
- Kitchen staff can update menu item availability; the backend kitchen branch only updates the `available` field.

## Original source files

- `views/dashboard.php`
- `script.js`
- `models/AppModel.php`
- `api.php` and `controllers/ApiController.php`
