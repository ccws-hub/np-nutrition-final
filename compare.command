#!/bin/bash
set -eu
cd -- "$(dirname -- "$0")"
if [ -f storage/np-server-report.json ]; then
 php tools/compare.php --server storage/np-server-report.json
fi
php tools/compare.php --public
