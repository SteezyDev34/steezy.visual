#!/bin/sh
# Copie le thème BionickWP (acheté sur ThemeForest, absent du dépôt) dans Bedrock
# et corrige ses deux widgets, incompatibles avec PHP 8.
# Usage : bin/install-theme.sh [chemin/vers/main_file_bionick/bionickwp]
set -eu
cd "$(dirname "$0")/.."
SRC="${1:-../main_file_bionick/bionickwp}"
DEST=web/app/themes/bionickwp

[ -f "$SRC/style.css" ] || { echo "Thème introuvable dans : $SRC" >&2; exit 1; }
[ ! -e "$DEST" ] || { echo "$DEST existe déjà, rien à faire."; exit 0; }

cp -R "$SRC" "$DEST"
chmod -R u+rwX,go+rX "$DEST"
for w in social contact; do
  f="$DEST/custom-widget/widget/$w-widget.php"
  sed -E 's/function Custom_[A-Za-z]+_DeWidget\(\)/function __construct()/' "$f" > "$f.tmp" && mv "$f.tmp" "$f"
done
# Le thème cherche son logo par défaut un dossier trop haut
[ -e "$DEST/includes/images/logo.png" ] || cp "$DEST/includes/images/logo/logo.png" "$DEST/includes/images/logo.png"
echo "Thème installé dans $DEST"
