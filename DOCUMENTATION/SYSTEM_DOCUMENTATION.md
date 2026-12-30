# AURORA EHR System Documentation

## 1. Overview

AURORA EHR is a browser-based Electronic Health Record system built with PHP and MySQL. It provides an administrator login, patient registration, medical-record management, department selection, billing, patient transfer, discharge, automatic archiving, dashboard statistics, and audit tracking.

The project uses server-rendered PHP pages for application logic and HTML/CSS/JavaScript for the user interface. MySQL stores persistent patient and administrator data.

## 2. Main Features

### Authentication and Administration

- Administrator login and logout
- Password verification with PHP password hashing
- PHP session-based authentication
- Single-session tracking through the `session_id` field
- Department selection and one-change-per-day department updates
- Admin profile view

### Patient Management

- Add, view, update, and transfer patient records
- Store demographic, contact, insurance, and image information
- Search and filter patient records
- Calculate patient age from date of birth
- Prevent duplicate patient name and DOB combinations

### Medical Records

The system manages:

- Medical history
- Allergies
- Family history
- Lifestyle information
- Medication records
- Vital signs
- Diagnostic studies
- Treatment plans
- Laboratory results
- Progress notes
- Physical assessments
- Surgical records
- Discharge plans

### Billing

- Select a patient and view billing information
- Automatically create billing entries from medical records
- Calculate quantity multiplied by unit cost
- Track billing status: `pending`, `paid`, or `cancelled`
- Use Philippine Peso values in the billing module

### Transfers and Archiving

- Record patient transfers between departments
- Store transfer reason, logistics, safety flags, notifications, tasks, equipment, and belongings
- Automatically archive patients after a recorded discharge date and time has passed
- Move patient details to `archived_patients`
- Remove discharged patients from the active `patients` table

### Dashboard and Reporting

- Display patient and record counters
- Generate bar and doughnut charts with Chart.js
- Show activity by record category
- Show patients and medical data for review

### Audit Trail

The `audit_trail` table records insert, update, delete, and archive actions for patient-related operations. Audit records include the acting user, table name, record ID, patient ID, old/new values, timestamp, and IP address.

## 3. Application Entry Points

| File | Purpose |
| --- | --- |
| `index.php` | Login page and administrator authentication |
| `select_department.php` | Initial department selection |
| `dashboard.php` | Main dashboard and patient registration |
| `patients.php` | Active patient list and patient management |
| `records.php` | Central medical-record interface |
| `medical_summary.php` | Patient medical summary |
| `lab_diagnostic_results.php` | Laboratory and diagnostic records |
| `patient_billing.php` | Billing interface |
| `transfer_patient.php` | Transfer a patient |
| `patient_transfer_history.php` | View transfer history |
| `discharge_plan.php` | Create discharge plans |
| `auto_archive.php` | Automatic discharge archiving |
| `archived_patients.php` | View archived patients |
| `admin_profile.php` | View/update admin department |
| `audit_trail.php` | Audit logging helpers |
| `logout.php` | End the PHP session |

## 4. API-Like PHP Endpoints

These pages return JSON data for browser JavaScript or support browser actions:

- `get_patients_for_billing.php`
- `get_patient_billing.php`
- `update_billing_status.php`
- `get_patient_summaries.php`
- `get_transfer_details.php`
- `update_activity.php`

They use the same session and database access patterns as the main pages. Billing and transfer endpoints verify the administrator session before returning data.

## 5. Database

The database name is `ehr`. Import `ehr.sql` using phpMyAdmin or MySQL.

### Main Tables

| Table | Purpose |
| --- | --- |
| `admin` | Administrators, hashed passwords, sessions, departments |
| `patients` | Active patient demographic and insurance details |
| `medical_history` | Diagnosed conditions and medical-history notes |
| `allergies` | Patient allergies and reaction severity |
| `family_history` | Family medical conditions |
| `lifestyle_info` | Smoking, alcohol, exercise, diet, and drug-use information |
| `medications` | Medication and IV details |
| `vitals` | Blood pressure, heart rate, temperature, oxygen, and other vital signs |
| `diagnostics` | Diagnostic studies and radiology information |
| `treatment_plans` | Interventions, problems, scheduling, and education |
| `lab_results` | Laboratory tests and interpretations |
| `progress_notes` | Clinical progress notes |
| `physical_assessments` | System and body-area assessments |
| `surgeries` | Procedures, surgeons, hospitals, and complications |
| `discharge_plans` | Discharge summaries and follow-up instructions |
| `patient_transfers` | Transfer information and logistics |
| `patient_billing` | Billing items in Philippine Peso |
| `archived_patients` | Patients moved after discharge |
| `audit_trail` | Recorded database actions |

Patient-specific tables use `patient_id` foreign keys that reference `patients(id)`. These foreign keys use `ON DELETE CASCADE`, so deleting a patient removes dependent records.

## 6. Typical Workflows

### Login

1. `index.php` reads the username and password.
2. PHP prepares a parameterized query against `admin`.
3. The password is checked with `password_verify()`.
4. A PHP session is created and the admin session ID is stored.
5. The admin is sent to department selection or the dashboard.

### Add a Patient

1. The dashboard checks for a valid session and CSRF token.
2. Form values are trimmed and validated.
3. PHP checks for a duplicate name and date of birth.
4. A prepared statement inserts the patient.
5. The audit trail records the insert.

### Record Medical Information

1. A patient is selected.
2. The relevant module submits a form to its PHP page.
3. PHP validates and stores the values in a prepared statement.
4. Related records appear in patient summaries and dashboards.

### Generate Billing

1. `patient_billing.php` requests patient and billing data with JavaScript `fetch()`.
2. `get_patients_for_billing.php` lists available patients.
3. `get_patient_billing.php` retrieves billing records and generates new entries from existing clinical records.
4. Fixed Philippine Peso average values are assigned by record type.
5. Billing status updates are sent to `update_billing_status.php`.

### Archive a Patient

1. The system compares the current date/time with a patient's discharge date/time.
2. Matching patient details are copied to `archived_patients`.
3. The active patient record is deleted.
4. The archive action is logged in the audit trail.

## 7. Setup Instructions

### Requirements

- Windows with XAMPP, or an equivalent Apache, PHP, and MySQL environment
- PHP MySQLi extension
- Browser with JavaScript enabled
- Internet access for CDN-loaded Bootstrap, icons, Chart.js, and Google Fonts

### Database Setup

1. Start Apache and MySQL in XAMPP.
2. Open `http://localhost/phpmyadmin/`.
3. Create a database named `ehr`.
4. Import `ehr.sql`.
5. Confirm that the `ehr` database contains the tables listed above.

### Run the Application

1. Place this project under XAMPP's `htdocs` directory.
2. Start Apache and MySQL.
3. Open `index.php` through a local URL.
4. Log in using `admin` / `admin123`.

## 8. Security and Maintenance Notes

- Use prepared statements and parameter binding for database operations.
- Keep PHP sessions active for protected pages.
- Change the default administrator password after installation.
- Configure a non-empty MySQL password for real deployments.
- Move database credentials out of source code if the system is deployed outside a local development environment.
- Use HTTPS and secure session cookie settings in production.
- Review browser JavaScript and server-side validation before accepting data.
- Back up the `ehr` database regularly.
