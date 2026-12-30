# AURORA EHR Documentation

This folder contains documentation for the AURORA Electronic Health Record (EHR) system.

## Documentation Files

- [SYSTEM_DOCUMENTATION.md](SYSTEM_DOCUMENTATION.md) - System purpose, features, setup, architecture, database, workflows, and security.
- [TECHNOLOGY_GUIDE.md](TECHNOLOGY_GUIDE.md) - Technologies used and how they are used in the project.

## Quick Start

1. Install XAMPP.
2. Start Apache and MySQL.
3. Create a database named `ehr`.
4. Import `../ehr.sql` into the `ehr` database.
5. Make sure the project is inside XAMPP's `htdocs` directory.
6. Open:

   ```text
   http://localhost/AURORA-EHR UPDATED COPIES/EHR-LATEST-copy 15 Copy/index.php
   ```

7. Sign in with:
   - Username: `admin`
   - Password: `admin123`

The database credentials are in [../db.php](../db.php). They currently use `localhost`, `root`, no password, and database `ehr`.
