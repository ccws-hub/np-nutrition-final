#!/bin/bash
set -eu
cd -- "$(dirname -- "$0")"
php tools/admin.php
echo "Verwaltung bei laufendem Shop unter http://127.0.0.1:8123/?p=admin"
