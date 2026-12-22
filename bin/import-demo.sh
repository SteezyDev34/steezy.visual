#!/bin/sh
# Importe la démo « Slider » du thème. À lancer une seule fois, sur un site vide.
# Usage : bin/import-demo.sh [chemin/vers/main_file_bionick]
set -eu
cd "$(dirname "$0")/.."
SRC="${1:-../main_file_bionick}/Dummy Content/Dummy Content"
[ -f "$SRC/Demo 1 (Slider)/import-data.xml" ] || { echo "Données de démo introuvables dans : $SRC" >&2; exit 1; }

docker compose exec -T web rm -rf /tmp/demo
docker compose exec -T web mkdir -p /tmp/demo
docker compose cp "$SRC/Demo 1 (Slider)/import-data.xml" web:/tmp/demo/demo.xml
docker compose cp "$SRC/Widget Data/import-widget-data.wie" web:/tmp/demo/widgets.json
docker compose cp "$SRC/Demo 2 (Slideshow)/Revolution Slider Dummy Data/slider-home.zip" web:/tmp/demo/photos.zip
docker compose exec -T web sh -eu <<'SH'
wp() { command wp --allow-root "$@"; }
unzip -qoj /tmp/demo/photos.zip '*.jpg' -d /tmp/demo
wp plugin activate wordpress-importer
wp eval-file bin/import-demo.php before
wp import /tmp/demo/demo.xml --authors=skip --skip=attachment
wp eval-file bin/import-demo.php after
wp search-replace 'http://webredox.net/demo/wp/bionick/demo1' "$(wp option get home)" --all-tables --skip-columns=guid --report-changed-only
wp plugin deactivate wordpress-importer
wp rewrite flush
rm -rf /tmp/demo
SH
