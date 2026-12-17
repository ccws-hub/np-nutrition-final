#!/bin/bash
set -eu
cd -- "$(dirname -- "$0")"
php tools/mail.php
read -r -p "Zum Schließen Eingabetaste drücken. " answer || true
