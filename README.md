# Flowboard

Flowboard is a collaborative project management application. It lets you organize projects into workspaces, assign and comment on tasks, view them in a list or on a Kanban board, and track progress on a dashboard.

## Local setup

For local development, install PHP 8.3 or later with `pdo_pgsql`, Composer, Docker Compose, and the Symfony CLI.

```bash
composer install
docker compose up -d --wait database
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console tailwind:build
symfony server:start --no-tls
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000) and create an account.

## Data model

![Diagram of Flowboard's seven domain entities, showing their columns, keys, and relationship cardinalities](docs/database.svg)
