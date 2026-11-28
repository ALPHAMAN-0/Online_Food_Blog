#!/bin/sh
# Container start: make sure the database has its tables (and the demo data
# on a brand-new database), then hand over to Apache.
# install.php leaves existing tables and data alone, so this is safe on every start.
# Set AUTO_INSTALL=0 to skip it.

if [ "${AUTO_INSTALL:-1}" = "1" ]; then
    timeout 25 php /var/www/html/database/install.php --seed \
        || echo "foodly: database install skipped (is the database reachable?)" >&2
fi

exec apache2-foreground
