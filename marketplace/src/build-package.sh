#!/usr/bin/env bash
# Builds the Zhaket upload package: dist/irnoti-service-zhaket-<ver>.zip
#   Plugins/irnoti-service.zip   Documentation/User-Guide-fa.pdf   Help.pdf
set -euo pipefail
cd "$(dirname "$0")/../.."
VER=$(grep -m1 "Version:" irnoti-service/irnoti-service.php | sed 's/[^0-9.]*//')
S=$(mktemp -d); trap 'rm -rf "$S"' EXIT
mkdir -p "$S/Plugins" "$S/Documentation" marketplace/dist
rm -f marketplace/dist/*.zip marketplace/dist/*.pdf
zip -rq "$S/Plugins/irnoti-service.zip" irnoti-service -x '*.DS_Store' -x '*/.*'
cp "$S/Plugins/irnoti-service.zip" "marketplace/dist/irnoti-service-$VER.zip"
node marketplace/src/build-pdf.js; mv marketplace/dist/irnoti-service-guide-fa.pdf "$S/Documentation/User-Guide-fa.pdf" 2>/dev/null || true
node marketplace/src/build-help.js "$S/Help.pdf"
( cd "$S" && zip -rq "$OLDPWD/marketplace/dist/irnoti-service-zhaket-$VER.zip" Plugins Documentation Help.pdf )
unzip -Z1 "marketplace/dist/irnoti-service-zhaket-$VER.zip"
