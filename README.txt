CAMPUS LOST & FOUND - REPORT MODULE MERGE

FILES
- Report.html: combined Lost/Found report form.
- Report.css: responsive styling.
- Report.js: frontend validation and AJAX.
- Report.php: session-protected init and report-submit API.
- config.php: reuses the existing config/session.php and config/db.php.
- report_database_update.sql: adds the two report-specific fields to the existing items table.

IMPORTANT INSTALLATION
1. Back up your existing project and campus_lost_found database.
2. Copy Report.html, Report.css, Report.js, Report.php and config.php into the project root.
3. Keep your existing config/db.php and config/session.php. Do not replace them with a second database connection.
4. In phpMyAdmin, select the existing campus_lost_found database and import report_database_update.sql ONCE.
5. The migration adds items.item_now and items.confirmed. If either column already exists, remove that ADD COLUMN line before running the migration.
6. Open Report.html through Apache, never by double-clicking the file.
7. Dashboard buttons should link to Report.html?type=lost and Report.html?type=found.

DATABASE MAPPING
Teammate form fields are mapped into the shared schema:
- itemName -> items.title
- dateFound / item date -> items.item_date
- role/name/email/phone -> current logged-in users row (not user-entered identity)
- itemNow -> items.item_now (found reports only)
- confirmation -> items.confirmed
- selected category -> items.category_id
- authenticated account -> items.user_id
- lost/found selection -> items.type

The old teammate repository uses a separate found_item_db.found_items table. Do NOT import that separate database SQL. This module saves both report types into campus_lost_found.items so the dashboard can display them.

REQUIREMENTS
The existing users table must include: id, fullname, studentid, email, phone, usertype.
The existing categories table must include: id, name.
The existing items table must include the columns from campus_lost_found_full.sql, including user_id, type, title, category_id, location, item_date, description, contact_phone, status. The SQL migration adds item_now and confirmed.

After successful submission, the API returns JSON and the page displays a success message with a Dashboard link. The report is immediately stored in the shared items table.
