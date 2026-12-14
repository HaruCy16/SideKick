#!/usr/bin/env bash
# Builds an upload-ready copy of SideKick for InfinityFree (or any shared PHP host).
#
#   npm run build:deploy
#
# Output: dist/infinityfree/htdocs/  (upload its contents into the host's htdocs/)
#         dist/sidekick-infinityfree.zip  (same files, for the online file manager)
#
# The app expects to live at /SideKick/, so the bundle puts it in htdocs/SideKick/
# and adds a tiny htdocs/index.php that redirects the bare domain there.
# If config/local.production.php exists, it is shipped as config/local.php.
set -euo pipefail
cd "$(dirname "$0")/.."

OUT=dist/infinityfree/htdocs
APP=$OUT/SideKick
rm -rf dist/infinityfree dist/sidekick-infinityfree.zip
mkdir -p "$APP"

echo "→ Building CSS"
npx tailwindcss -i ./assets/css/main.css -o ./assets/css/output.css --minify >/dev/null 2>&1

echo "→ Copying runtime files"
cp index.php .htaccess "$APP/"
mkdir -p "$APP/assets/css"
cp assets/css/output.css "$APP/assets/css/"
cp -R assets/js assets/img "$APP/assets/"
for dir in api includes public; do cp -R "$dir" "$APP/"; done
mkdir -p "$APP/config"
cp config/config.php config/db.php "$APP/config/"
[ -f config/constants.php ] && cp config/constants.php "$APP/config/" || true
if [ -f config/local.production.php ]; then
  cp config/local.production.php "$APP/config/local.php"
  echo "  included config/local.production.php as config/local.php"
else
  cp config/local.example.php "$APP/config/local.example.php"
  echo "  no config/local.production.php: create config/local.php on the server from local.example.php"
fi

# Writable folders, closed to the web
for dir in sessions logs; do
  mkdir -p "$APP/$dir"
  printf 'Require all denied\nDeny from all\n' > "$APP/$dir/.htaccess"
done

# Bare domain → app
cat > "$OUT/index.php" <<'PHP'
<?php
header('Location: /SideKick/', true, 302);
exit;
PHP

find "$OUT" -name '.DS_Store' -delete
(cd dist/infinityfree && zip -qr ../sidekick-infinityfree.zip htdocs)

echo "✓ $(find "$OUT" -type f | wc -l | tr -d ' ') files in $OUT"
echo "✓ dist/sidekick-infinityfree.zip ($(du -h dist/sidekick-infinityfree.zip | cut -f1))"
echo "  Database: import database/init/01-schema.sql then 02-seed.sql in phpMyAdmin."
