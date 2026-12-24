# Campus Lost & Found

## Run with XAMPP

1. Put this folder in `htdocs/WebTech_FinalTerm`. Start Apache and MySQL. Use PHP 8.1+ with MySQLi and mysqlnd.
2. In phpMyAdmin, import **campus_lost_found_full.sql**. It creates `campus_lost_found`, the users, categories and items tables, and eight categories. You can also import it into a setup that already uses this project's users-only `database.sql`. The separate `Dashboard_db.sql` is for an older version.
3. The defaults in `config/db.php` use localhost, root and an empty password for local development. Change them if needed or set `DB_HOST`, `DB_USER`, `DB_PASS` and `DB_NAME` in your environment.
4. Open [the app](http://localhost/WebTech_FinalTerm/), create an account and log in. If you use a different folder name, change the URL to match.

With PHP and MySQL already installed, import the same SQL file and run `php -S 127.0.0.1:8000` in this folder. Open [localhost on port 8000](http://127.0.0.1:8000/).

## Try the project

- **Registration** takes an ID like `23-12345-1`, generates its `@student.aiub.edu` email and saves a password hash. Self-registration supports Student, Faculty and Staff. Only an existing administrator should assign Admin access.
- **Login** accepts the ID or email. The optional 30-day cookie fills in only the identifier. To remove it, uncheck the box and log in. Log out ends the session.
- **Dashboard** lists open items, newest first. Combine the Lost or Found tab with any search fields, or leave them blank. Expand an item to see the description and reporter's contact information.
- **My reports** includes your resolved items. Mark one resolved to remove it from campus search, or delete your own entry. **Profile** lets you change your name, phone or password.
- **Report lost item** opens the Lost tab of `Found.html`. **Report found item** opens `Report.html`. Those existing forms run in the browser only. Their submissions do not write to MySQL, so the dashboard starts empty on a fresh database.

## Optional local dashboard test

After registering, replace the example ID below with your own test ID. Run this once in phpMyAdmin to add two items for that account.

```sql
USE campus_lost_found;
INSERT INTO items (user_id, type, title, category_id, location, item_date, description)
SELECT u.id, 'lost', 'Blue notebook', c.id, 'Library', CURDATE(), 'Blue cover with a white label'
FROM users u, categories c WHERE u.studentid = '23-12345-1' AND c.name = 'Books';

INSERT INTO items (user_id, type, title, category_id, location, item_date, description)
SELECT u.id, 'found', 'Key ring', c.id, 'Cafeteria', CURDATE(), 'Two keys on a metal ring'
FROM users u, categories c WHERE u.studentid = '23-12345-1' AND c.name = 'Keys';
```

Refresh the dashboard. Check that **My reports** shows two open items. Resolve one and confirm it stays in your list while disappearing from campus results. A second account should see only the remaining open item and should have no controls for editing it.

## Code guide

- `index.php` chooses login or dashboard. The older `Login.html` and `Dashboard.html` links still work.
- `Registration.php`, `Login.php`, `Logout.php` and `Profile.php` handle accounts. `Account.js` displays validation messages without a page reload. The forms also submit directly to PHP.
- `Dashboard_login.php` checks the session. `Dashboard.php` reads and updates items. `Dashboard.js` refreshes search results. Signed-in clients can request JSON with `Dashboard.php?format=json&q=keys`.
- `config/` holds the database, session, validation and shared page templates. `Style.css` and `Dashboard.css` style the active pages. The older HTML backups and their scripts are not part of the app.
