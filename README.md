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

## Extensions du thème

Installées par Composer : Redux Framework, Meta Box, Contact Form 7.

À récupérer séparément, car les liens de téléchargement du thème ne répondent plus (404) :

- **Bionick Plugin** : demandé par le thème, à demander à l'auteur (webRedox).
- **Visual Composer (WPBakery)** et **Revolution Slider** : extensions payantes.

Tant qu'elles manquent, le contenu de démonstration ne peut pas s'afficher comme sur la démo.
