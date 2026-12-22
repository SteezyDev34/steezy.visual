#!/bin/sh
# Installe tout : dépendances Composer, thème, WordPress en français, extensions.
set -eu
cd "$(dirname "$0")/.."
[ -f .env ] || { echo "Crée d'abord .env à partir de .env.example" >&2; exit 1; }

bin/install-theme.sh "$@"
docker compose up -d --build --wait
docker compose exec -T web composer install --no-interaction
docker compose exec -T web sh -eu <<'SH'
wp() { command wp --allow-root "$@"; }
val() { sed -n "s/^$1='\(.*\)'$/\1/p" .env; }
if ! wp core is-installed 2>/dev/null; then
  wp core install --url="$(val WP_HOME)" --title="Steezy Visual" \
    --admin_user="$(val WP_ADMIN_USER)" --admin_password="$(val WP_ADMIN_PASSWORD)" \
    --admin_email="$(val WP_ADMIN_EMAIL)" --skip-email
  wp language core install fr_FR --activate
  wp rewrite structure '/%postname%/'
fi
wp plugin activate redux-framework meta-box contact-form-7
wp theme activate bionickwp
SH
echo "Site prêt : https://steezy.visual.local"
