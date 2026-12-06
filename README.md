# AGAPBAYAN – AI Health Analytics Dashboard

A responsive PHP + MySQL starter application for Barangay San Francisco Health Center.

## Requirements
- PHP 8.1+
- MySQL 8+ / MariaDB 10.5+
- Apache (XAMPP is fine)
- Internet connection for Chart.js and Leaflet CDN assets

## Installation (XAMPP)
1. Extract `agapbayan_dashboard.zip` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import `database/schema.sql`.
4. Edit `config/database.php` if your MySQL username/password differs.
5. Visit `http://localhost/agapbayan_dashboard/`.
6. Demo login:
   - Email: `admin@agapbayan.local`
   - Password: `password`
   Change this password immediately for real deployment.

## Included
- Responsive admin dashboard and collapsible mobile sidebar
- KPI cards, health trend chart, report status, inventory alerts
- Leaflet community map with illustrative sample coordinates
- AI insights panel (rule-based demo summaries, not a medical AI model)
- Health reports, inventory, services, announcements, analytics pages
- Role-aware login foundation and PHP session protection
- MySQL schema and sample data

## Important
- All included records and map coordinates are fictional demo data. Replace them with approved barangay data.
- This starter does not diagnose, prescribe, predict outbreaks, or replace health professionals.
- The AI insights are transparent rule-based summaries. Do not label them as clinical AI or use them for diagnosis.
- Before real use, add CSRF protection, audit logs, HTTPS, backups, password policy, consent/privacy notices, input validation review, and a privacy/security assessment. Comply with the Data Privacy Act of 2012 and applicable DOH/LGU rules.
- Do not store identifiable patient health information in this demo without formal authorization and appropriate safeguards.
