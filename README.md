# SAFIRA

SAFIRA is a shared emergency reporting app. Its pages use HTML, CSS, and browser JavaScript. A JavaScript server handles accounts and the API, and a MySQL-compatible database stores shared reports and accounts.

## Deploy on Render's free web plan

The Blueprint creates one free Render web service. It uses TiDB Cloud Starter for the MySQL-compatible database because Render does not include a free managed MySQL database. TiDB Cloud Starter has a free monthly quota; configure its spending limit to $0 to prevent usage beyond that quota from being charged. When the quota is reached, database connections are denied until the quota resets or the limit is changed. Render's free web service can sleep when idle.

1. Create a **MySQL-compatible TiDB Cloud Starter** instance. Choose a region near your Render service.
2. In TiDB's SQL editor, run the contents of `safira.sql` to create the `safira` database and tables.
3. In TiDB's network access settings, allow `0.0.0.0/0` because Render free services use changing outbound IP addresses. This permits network access from any IP, so use a strong database password and TLS.
4. Push this repository to GitHub, then in Render create a Blueprint and connect the repository. Render reads `render.yaml` from the selected branch.
5. When prompted, enter `SAFIRA_DB_HOST`, `SAFIRA_DB_USER`, `SAFIRA_DB_PASSWORD`, `SAFIRA_ADMIN_PASSWORD`, and `SAFIRA_STAFF_CODE`. Use the TiDB connection dialog's host and username; the port (`4000`), database name (`safira`), and TLS setting are already configured.
6. Deploy and open the URL for `safira-app`. Sign in as `admin` using the password set in `SAFIRA_ADMIN_PASSWORD`.

Keep all passwords and codes private. The app uses TLS for its TiDB connection when `SAFIRA_DB_SSL=true`.

## Run locally

Install Node.js 20 or newer and MySQL 8. Import `safira.sql` into the `safira` database, then set `SAFIRA_DB_HOST`, `SAFIRA_DB_NAME`, `SAFIRA_DB_USER`, `SAFIRA_DB_PASSWORD`, `SAFIRA_ADMIN_PASSWORD`, `SAFIRA_STAFF_CODE`, and `SESSION_SECRET` in your shell. Set `SAFIRA_DB_SSL=true` when connecting to a cloud MySQL-compatible database that requires TLS. Run `npm install` followed by `npm start`, then open `http://localhost:10000/`.

## Pages and files

- `public/`: HTML pages, CSS, and browser JavaScript.
- `server.js`: JavaScript API and web server.
- `safira.sql`: MySQL tables and indexes.
- `render.yaml`: Free Render web service configuration.
