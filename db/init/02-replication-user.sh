#!/bin/bash
# Creates the replication user used by the slave to pull binlog from the master.
# Runs only on first init of the master container.
set -euo pipefail

mysql -uroot -p"${MARIADB_ROOT_PASSWORD}" <<SQL
CREATE USER IF NOT EXISTS '${MARIADB_REPL_USER}'@'%' IDENTIFIED BY '${MARIADB_REPL_PASSWORD}';
GRANT REPLICATION SLAVE, REPLICATION CLIENT ON *.* TO '${MARIADB_REPL_USER}'@'%';
FLUSH PRIVILEGES;
SQL
