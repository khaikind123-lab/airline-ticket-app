#!/bin/bash
# Starts MySQL with a fresh copy of the sample data, then the web app on $PORT (Render sets it).
cd /home/ubuntu/space
PORT=${PORT:-10000}
DATA=/tmp/mysql-data; SOCK=/tmp/mysqld.sock; LOG=/tmp/mysqld.err

fail() {  # show what went wrong instead of an empty page
    mkdir -p /tmp/fail
    { echo "<pre>Start-up failed: $1"; echo; tail -n 60 "$LOG" /tmp/load.err 2>/dev/null; echo "</pre>"; } > /tmp/fail/index.html
    exec php -S 0.0.0.0:$PORT -t /tmp/fail
}

rm -rf "$DATA" && mkdir -p "$DATA"
mysqld --no-defaults --initialize-insecure --datadir="$DATA" --log-error="$LOG" || fail "mysqld --initialize"
mysqld --no-defaults --datadir="$DATA" --socket="$SOCK" --port=3306 --bind-address=127.0.0.1 \
    --mysqlx=0 --skip-log-bin --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci \
    --default-time-zone=+07:00 --secure-file-priv=/tmp --pid-file=/tmp/mysqld.pid --log-error="$LOG" \
    --performance-schema=OFF --innodb-buffer-pool-size=32M --innodb-log-buffer-size=4M \
    --max-connections=40 --table-open-cache=200 --tmp-table-size=8M --max-heap-table-size=8M &   # fits in 512 MB
for i in $(seq 90); do mysqladmin --no-defaults --socket="$SOCK" -uroot ping >/dev/null 2>&1 && break; sleep 1; done
mysqladmin --no-defaults --socket="$SOCK" -uroot ping >/dev/null 2>&1 || fail "MySQL did not start"

# the app logs in as its own user; the password is new on every start and never stored in the repo
PW=$(head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24)
SQL="mysql --no-defaults --socket=$SOCK -uroot --default-character-set=utf8mb4"
$SQL < sql/airline_ticket_db.sql 2>/tmp/load.err || fail "loading airline_ticket_db.sql"
$SQL < sql/seed_data.sql 2>>/tmp/load.err || fail "loading seed_data.sql"
$SQL -e "CREATE USER 'airline'@'127.0.0.1' IDENTIFIED BY '$PW'; GRANT SELECT, INSERT, UPDATE, DELETE ON airline_ticket.* TO 'airline'@'127.0.0.1';" 2>>/tmp/load.err || fail "creating the app user"

cat > app/config.local.php <<PHP
<?php
return ["host" => "127.0.0.1", "port" => 3306, "user" => "airline", "password" => "$PW", "database" => "airline_ticket"];
PHP
unset PW
echo "Airline Ticket app is ready on port $PORT"
exec env PHP_CLI_SERVER_WORKERS=4 php -d date.timezone=Asia/Ho_Chi_Minh -d default_charset=UTF-8 \
    -d display_errors=Off -d log_errors=On -S 0.0.0.0:$PORT -t app app/router.php
