# Foundly — Campus Lost & Found (PHP + MySQL)

## Requirements
- XAMPP with Apache, MySQL and PHP
- A modern browser (Chrome, Edge, Firefox)

## Install on XAMPP
1. Copy the complete `Foundly` folder into `C:\xampp\htdocs\Foundly`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin`.
4. Select the **Import** tab and import `database.sql` from this folder.
5. Open `config/config.php`. For a local XAMPP install, the default database settings are usually correct. Change the admin email/password before presenting.
6. Open the website at `http://localhost/Foundly/` (do not double-click `index.html`).

## Demo admin login
- Email: `admin@foundly.edu`
- Password: `Foundly@123`

Change both in `config/config.php` before sharing the project. Student login in this hackathon prototype asks for name, roll number and email but does not verify a password; add college SSO or password verification before real/public deployment.

## Backend features
- Student item report submission saved in MySQL
- Student sees reports and notifications associated with their email
- Admin sees all reports and SOS alerts
- Admin can update case status and create student notifications
- Admin can confirm suggested lost/found matches
- PHP session-based login and role checks for admin-only actions

## Notes
- Run only through `http://localhost/Foundly/` so PHP executes.
- The optional photo input is currently a visual placeholder and does not upload files.
- The language selector is a UI demo; translations need a translation service.
- SOS reports appear in the admin dashboard; they do not contact emergency services.
