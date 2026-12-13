# Airline Ticket Management

DBMS mini-project (MAFE204IU, Problem 1.1): PHP + MySQL 8.

This repository runs the app on Render (free plan) in one Docker container:
MySQL 8.0 and PHP's built-in web server (`app/router.php` only lets the pages of the app be opened).

- `app/` — the web app (same files as `airline-app/` in the submitted zip)
- `sql/` — `airline_ticket_db.sql` (tables and CHECK constraints) and `seed_data.sql` (sample data)
- `start.sh` — starts MySQL, loads the sample data, starts the web server
- `render.yaml` — Render settings

The sample data is loaded again every time the app starts. On the free plan the app sleeps after
15 minutes without visits; the next visit wakes it up in about a minute, with fresh sample data.
