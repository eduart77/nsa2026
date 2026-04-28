#!/bin/bash
# Slave bootstrap: dumps the master (with GTID position), restores it locally,
# then points the slave at the master and starts replication.
# Runs only on first init of db-slave (executed by the MariaDB entrypoint while
# a temporary local mysqld is up on the unix socket).
set -euo pipefail

echo "[slave-init] waiting for master to be reachable..."
for i in {1..60}; do
    if mysql -h"${MASTER_HOST}" -u"${MASTER_REPL_USER}" -p"${MASTER_REPL_PASSWORD}" -e 'SELECT 1' >/dev/null 2>&1; then
        echo "[slave-init] master is up."
        break
    fi
    sleep 2
done

echo "[slave-init] dumping master with GTID position..."
mariadb-dump \
    -h"${MASTER_HOST}" \
    -u"${MASTER_REPL_USER}" -p"${MASTER_REPL_PASSWORD}" \
    --all-databases --single-transaction --gtid \
    --routines --triggers --events > /tmp/master-dump.sql

echo "[slave-init] restoring master dump locally..."
mysql -uroot -p"${MARIADB_ROOT_PASSWORD}" < /tmp/master-dump.sql
rm -f /tmp/master-dump.sql

echo "[slave-init] CHANGE MASTER + START SLAVE..."
mysql -uroot -p"${MARIADB_ROOT_PASSWORD}" <<SQL
STOP SLAVE;
CHANGE MASTER TO
    MASTER_HOST='${MASTER_HOST}',
    MASTER_USER='${MASTER_REPL_USER}',
    MASTER_PASSWORD='${MASTER_REPL_PASSWORD}',
    MASTER_USE_GTID=slave_pos;
START SLAVE;
SQL

echo "[slave-init] slave status (should show Slave_IO_Running=Yes / Slave_SQL_Running=Yes):"
mysql -uroot -p"${MARIADB_ROOT_PASSWORD}" -e 'SHOW SLAVE STATUS\G' \
    | grep -E 'Slave_IO_Running|Slave_SQL_Running|Seconds_Behind_Master|Last_(IO|SQL)_Error' || true
