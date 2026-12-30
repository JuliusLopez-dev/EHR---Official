# Technology and Usage Guide

## Technology Stack

| Technology | Where It Is Used | How It Is Used |
| --- | --- | --- |
| PHP | Server-side application pages and endpoints | Authentication, sessions, forms, data validation, database queries, redirects, JSON responses, and server-rendered HTML |
| MySQL | Database | Stores administrators, patients, clinical records, billing, transfers, archives, and audit logs |
| XAMPP | Local development environment | Provides Apache HTTP Server, MySQL/MariaDB, PHP, and phpMyAdmin |
| Apache | Web server | Receives browser requests and executes PHP files |
| HTML5 | All interface pages | Defines forms, tables, navigation, modals, canvases, and page structure |
| CSS3 | `header.php`, inline page styles, and Bootstrap classes | Responsive layout, gradients, cards, buttons, animations, modal styling, and custom themes |
| JavaScript | Inline scripts and `fetch()` calls | Form validation, date calculations, inactivity handling, dynamic data loading, counters, and chart creation |
| Bootstrap 5 | Linked from jsDelivr in many pages | Grid layout, responsive navigation, cards, forms, modals, alerts, and buttons |
| Bootstrap Icons | Linked from jsDelivr | Icons for actions and interface labels |
| Font Awesome | Login and selected interface elements | Material and interface icons |
| Google Fonts / Material Symbols | Login page and icon elements | Typography and material-style icons |
| Chart.js | `dashboard.php` | Displays bar and doughnut charts for medical-record statistics |
| MySQLi | `db.php` and PHP modules | Connects PHP to MySQL and executes prepared statements |
| PHP Sessions | Login-protected pages | Keeps the administrator signed in and stores CSRF/session state |
| JSON | PHP endpoint responses | Transfers patient, billing, summary, and transfer data to browser JavaScript |

## PHP

PHP is the main server-side language.

Examples of usage:

- `session_start()` creates and restores login sessions.
- `$_SESSION['admin']` and `$_SESSION['admin_id']` identify the signed-in administrator.
- `password_verify()` checks login passwords.
- `password_hash()` converts passwords to secure hashes.
- `prepare()`, `bind_param()`, `execute()`, and `get_result()` perform safe database operations.
- `header("Location: ...")` redirects users between pages.
- `json_encode()` converts server data to JSON.
- `htmlspecialchars()` and `trim()` help sanitize output and form values.
- `random_bytes()` and `bin2hex()` generate CSRF tokens.

Protected pages check `$_SESSION['admin']` before loading data. `logout.php` clears the session and removes the stored session ID from MySQL.

## PHP and MySQLi Database Connection

The central database connection is in [../db.php](../db.php):

```php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "ehr";
```

`db.php` creates a MySQLi connection and sets the character set to `utf8mb4`.

The system uses SQL tables and foreign keys. Patient-related records link to `patients.id`, with cascading deletion for dependent records.

## HTML and CSS

HTML defines:

- Login and registration forms
- Patient and record tables
- Bootstrap modals
- Dashboard cards
- Navigation menus
- Chart canvases
- Billing and transfer forms

CSS is mostly inline within PHP files and uses:

- Bootstrap utility and component classes
- Custom green-and-white themes
- Responsive media queries
- Gradient backgrounds
- Card shadows and hover effects
- Fixed navigation styling

## JavaScript

JavaScript appears in inline `<script>` blocks. It is used for:

- Browser form validation
- Automatic age calculation from DOB
- Inactivity timeout tracking
- Alert auto-dismissal
- Dynamic patient lookup
- Fetching and displaying billing data
- Updating billing status
- Loading transfer and medical-summary details
- Rendering Chart.js graphs

Browser storage is also used:

- `localStorage` stores the latest activity timestamp for inactivity checks.
- PHP sessions remain the actual server-side authentication mechanism.

## Bootstrap

Bootstrap 5 supplies responsive components, including:

- Responsive navigation
- Grid containers and columns
- Cards
- Tables
- Forms
- Modals
- Alerts
- Buttons
- Dropdowns

Bootstrap JavaScript enables modal dialogs and alert behavior.

## Chart.js

The dashboard loads Chart.js from jsDelivr. PHP retrieves record counts and converts them to JSON. JavaScript then creates:

- A bar chart showing record counts
- A cumulative line dataset
- A doughnut chart showing the proportion of each record category

## JSON PHP Endpoints

The endpoint PHP files act as small HTTP APIs within the application. JavaScript sends `fetch()` requests and receives JSON responses for data such as:

- Patients available for billing
- A selected patient's billing items
- Patient medical summaries
- Patient transfer details
- Billing status changes

These endpoints set JSON response headers and verify authentication before processing requests.

## Database Schema Organization

The schema is in [../ehr.sql](../ehr.sql). It creates tables for:

- Administrator accounts
- Patient demographics
- Medical history and clinical records
- Transfers and discharge plans
- Billing
- Archiving
- Auditing

Most clinical tables include a `patient_id` foreign key and are linked to the patient lifecycle.

## External CDN Dependencies

The application loads some assets from external CDNs:

- Bootstrap CSS and JavaScript
- Bootstrap Icons
- Font Awesome
- Chart.js
- Google Fonts / Material Symbols

The system may require internet access for these assets. For a fully offline deployment, vendor copies of each library should be stored in the project and referenced locally.
