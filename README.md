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

## Security & CI

Every pull request, push to `main`, and weekly scheduled run executes the GitHub Actions pipeline in `.github/workflows/ci.yml`:

- **Secret scanning**: Gitleaks scans Git history for leaked credentials.
- **Dependency security**: `composer validate`, `composer audit`, PR Dependency Review, and weekly Dependabot updates (`.github/dependabot.yml`).
- **SAST**: Semgrep (PHP, OWASP Top 10, Dockerfile, GitHub Actions) with SARIF upload to GitHub Code Scanning.
- **Symfony & tests**: YAML/Twig/container linting, Doctrine schema and migration validation, and PHPUnit against PostgreSQL 16.
- **Container security**: Hardened multi-stage production `Dockerfile` (non-root FrankenPHP) scanned by Trivy for IaC misconfigurations and image CVEs.

### Production Docker build

```bash
docker build -t flowboard:prod .
docker run --rm -p 8080:8080 \
  -e APP_SECRET="<strong-random-secret>" \
  -e DATABASE_URL="postgresql://user:password@host:5432/flowboard?serverVersion=16&charset=utf8" \
  flowboard:prod
```

See `SECURITY.md` for vulnerability reporting guidelines.
