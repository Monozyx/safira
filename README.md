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

## earthquake steps
I haven’t implemented the earthquake alert controls yet. The school needs to provide its approved evacuation map and instructions before I can add them responsibly; I shouldn’t invent safe routes or assembly areas. The feature can then let an admin activate and clear an alert that displays those approved materials.

Here’s a simple step-by-step plan:
1. Ask the school for its official earthquake plan. Get the approved evacuation routes, assembly areas, exits, and instructions from the school’s DRRM coordinator. Don’t choose locations yourself.
2. Get or draw a campus map. Mark each building, exit, evacuation route, assembly area, and any places people should avoid. Ask the school to check and approve it.
3. Add an “Earthquake Alert” page to SAFIRA. Show the alert, when it was posted, who posted it, and the school’s approved instructions. Only authorized staff, such as an admin or DRRM coordinator, should be able to post or end an alert.
4. Show the map and instructions during an alert. Put the most important instructions at the top so people can find them quickly on a phone.
5. Keep the basic safety instruction clear. During shaking, show: “Drop, Cover, and Hold On.” After shaking stops, show the school’s approved evacuation instructions. PHIVOLCS recommends Drop, Cover, and Hold during strong shaking, then moving to a safe area afterward.PHIVOLCS guidance
6. Test it with the school. Ask the DRRM coordinator to review the map and instructions, then try the page on phones during a drill. Fix anything that is hard to see or follow.
For your project, start with steps 1–3: get the approved plan, prepare the map, and build the alert page. That gives you something useful to demonstrate while making sure the safety information comes from the school.