#!/bin/sh
set -eu

until nc -z mariadb 3306; do echo 'waiting for mariadb...'; sleep 1; done

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

diff_status=0
diff_out=$(php bin/console doctrine:migrations:diff --no-interaction 2>&1) || diff_status=$?
echo "$diff_out"
if [ "$diff_status" -ne 0 ] && ! echo "$diff_out" | grep -q 'No changes detected'; then
  exit "$diff_status"
fi

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

mkdir -p /var/www/migrate_state
touch /var/www/migrate_state/done
