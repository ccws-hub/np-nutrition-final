#!/bin/bash
set -eu
cd -- "$(dirname -- "$0")"
if ! command -v php >/dev/null 2>&1; then
 echo "PHP fehlt. Hinweise zur Einrichtung stehen in README.md."
 exit 1
fi
php tests/paths.php
php tests/catalog.php
php tests/stripe.php
php tests/inventory.php
php tests/accounts.php
php tests/comparison.php
echo "Öffne http://127.0.0.1:8123 im Browser. Zum Beenden Strg+C drücken."
exec php -S 127.0.0.1:8123 -t "$PWD/public"
