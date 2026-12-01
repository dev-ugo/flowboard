# Flowboard

Flowboard est une application de gestion de projets collaborative. Elle permet d’organiser des projets par espace de travail, d’assigner et de commenter des tâches, de les afficher en liste ou en tableau Kanban et de suivre l’avancement depuis un tableau de bord.

## Démarrage local

Pour le développement local, installer PHP 8.3 ou supérieur avec `pdo_pgsql`, Composer, Docker Compose et la CLI Symfony.

```bash
composer install
docker compose up -d --wait database
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console tailwind:build
symfony server:start --no-tls
```

Ouvrir [http://127.0.0.1:8000](http://127.0.0.1:8000) et créer un compte.

## Modèle de données

![Diagramme des sept entités métier de Flowboard avec leurs colonnes, leurs clés et leurs cardinalités](docs/database.svg)
