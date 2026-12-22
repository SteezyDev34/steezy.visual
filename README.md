# STEEZY VISUAL

Site WordPress local basé sur [Bedrock](https://roots.io/bedrock/), Composer et Docker, avec le thème BionickWP 5.1.

## Prérequis

- [OrbStack](https://orbstack.dev), qui sert le domaine `steezy.visual.local` en HTTPS sans modifier `/etc/hosts`. PHP et Composer tournent dans le conteneur.
- Le thème **BionickWP**, acheté sur ThemeForest. Il n'est pas dans ce dépôt : ses images et son CSS ne sont pas sous licence GPL.

## Installation

1. Copier `.env.example` en `.env`, puis remplacer les `changeme` et les `generateme` ([générateur de clés](https://roots.io/salts.html)).
2. Lancer l'installation en indiquant le dossier du thème :

   ```bash
   bin/setup.sh ../main_file_bionick/bionickwp
   ```

Site : <https://steezy.visual.local>
Admin : <https://steezy.visual.local/wp/wp-admin/>, avec `WP_ADMIN_USER` et `WP_ADMIN_PASSWORD` du fichier `.env`.

`bin/install-theme.sh` copie le thème et corrige deux widgets incompatibles avec PHP 8 ainsi que le chemin du logo.

## Au quotidien

```bash
docker compose up -d      # démarrer
docker compose stop       # arrêter
docker compose exec web composer require wp-plugin/nom-extension
docker compose exec web wp --allow-root plugin list
```

Les extensions s'ajoutent avec Composer, pas depuis l'admin, pour rester suivies dans `composer.json`.
`docker compose down -v` efface la base de données.

## Contenu de démo

```bash
bin/import-demo.sh ../main_file_bionick
```

À lancer une seule fois, sur un site vide. Les photos de la démo ne sont plus en ligne : le script les remplace par les trois photos livrées avec le thème, recadrées.

## Extensions

Gérées par Composer (`composer install` les installe toutes) :

| Paquet | Rôle |
| --- | --- |
| `wp-plugin/redux-framework` | Panneau « Bionick Options » (requis par le thème) |
| `wp-plugin/meta-box` | Champs des pages et des projets (requis par le thème) |
| `wp-plugin/contact-form-7` | Formulaire de contact (requis par le thème) |
| `wp-plugin/wordpress-importer` | Import de la démo, désactivé ensuite |

Absentes des dépôts Composer publics :

| Extension | Situation |
| --- | --- |
| Bionick Plugin | Introuvable (404). Remplacé par `web/app/mu-plugins/bionick-compat.php`. |
| Visual Composer (WPBakery) | Payant. Facultatif : ajoute l'éditeur visuel. Les pages de la démo s'affichent sans lui. |
| Revolution Slider | Payant. Facultatif : utile seulement pour la démo 2 (Slideshow). |

`bionick-compat.php` ne couvre pas les éléments « Bionick Blog » et « Bionick Portfolio » de Visual Composer ; les modèles de page Blog et Portfolio du thème les remplacent.
