# SAFIRA MVP - report routing and status updates

Tests the core mechanism: a submitted report reaches the right department's
responder page, and the responder's status updates show on the reporter's screen.

## Run it
Option 1 (XAMPP): copy this folder into htdocs, open http://localhost/safira-mvp/
Option 2 (PHP installed): in this folder run `php -S localhost:8000`, open http://localhost:8000/

Needs PHP with the pdo_sqlite extension (on by default in XAMPP). No database setup:
safira.db is created automatically.

## Test it
1. Open index.php in one tab and responder.php in another (same computer for timing).
2. On responder.php choose the department. Routing: Medical -> Clinic, Fire and Security -> Security,
   Plumbing and Electrical -> Maintenance, Other -> Admin Office.
3. Send a report from index.php. It should appear on the responder page within about 2 seconds
   (the page checks every 2 s). The card shows how many seconds after sending it appeared.
4. Press Acknowledged / Responding / Resolved on the responder page. The reporter page status updates.
5. Try an empty room number or no category: the form should reject it.

Every status change is saved with a timestamp in the status_log table.

## Files
db.php (database and routing), api.php (JSON API), index.php (reporter), responder.php, style.css


## Accounts
# Admin Account

ID: admin
Password: admin123

# Reporter Users

ID: 2024009019
Password: anga123

ID: 2024001186
Password: abrenica123

ID: 2024012280
Password: bongs123

# Responders Users

ID: 2024001827
Password: edessa123

ID: 2024003951
Password: dalisay123

ID: 2024006248
Password: felix123

ID: 202400117
Password: law123

ID: 
Password: 

ID: 
Password: 