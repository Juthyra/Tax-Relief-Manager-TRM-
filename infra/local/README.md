# infra/local: local development stack

Docker only (ADR-003). Test data only. Rules for this environment: /AGENTS.md section 3.
Needs Docker Desktop (Docker 29 or later, Compose v2+). Nothing else is installed on the laptop.

## Services (backend)

| Service | Image | Port | Notes |
| --- | --- | --- | --- |
| `app` | built from `Dockerfile` (`php:8.5.13-cli`, Composer 2.11.2, Laravel 13.44.1) | 127.0.0.1:8000 | non-root user, `php artisan serve`, healthcheck on `/up` |
| `db` | `postgres:18.7` | not published | data in volume `pgdata`, databases `trm` (development) and `trm_test` (tests), healthcheck `pg_isready` |

Not added yet: Node/Vite (front end), Mailpit, the document-tools container.

## First start

Run these from `infra/local`.

```bash
cp ../../src/.env.example ../../src/.env      # test values only; .env is never committed
docker compose build
docker compose run --rm --no-deps app sh -c "composer install && php artisan key:generate"
docker compose up -d --wait
docker compose exec app php artisan migrate
```

Check: `curl http://127.0.0.1:8000/up` returns 200.

## Daily use

```bash
docker compose up -d --wait                  # start
docker compose exec app php artisan test     # tests
docker compose exec app composer require ... # packages (always inside the container)
docker compose logs -f app                   # logs
docker compose down                          # stop (keeps data)
docker compose down -v                       # stop and DELETE database and vendor volumes
```

## Tests (PostgreSQL)

Tests run on PostgreSQL 18 in a separate database `trm_test` (ADR-004 point 8), never on the development database `trm`. `src/phpunit.xml` forces this, and `tests/Feature/DatabaseTest.php` fails if it ever changes.

`initdb/01-create-test-db.sql` creates `trm_test` when the `pgdata` volume is first created. If your volume already exists, create it once by hand:

```bash
docker compose exec db psql -U trm -d postgres -c "CREATE DATABASE trm_test OWNER trm"
```

## How the stack was created (24 to 25/11/2026 versions)

1. Pulled the pinned images from GDE-001 section 4.
2. Created the Laravel skeleton in a container: `docker run --rm -v <dir>:/app -w /app composer:2.11.2 create-project laravel/laravel`, then copied it into `src/`. Removed the `AGENTS.md` and `CLAUDE.md` that Laravel generates (they clash with the repo rules) and the SQLite file.
3. Set `src/.env.example` to PostgreSQL (`DB_HOST=db`, database and user `trm`, test password).
4. Wrote `Dockerfile` (PHP extensions `pdo_pgsql`, `pcntl`, `bcmath`, `zip`; non-root user with the host UID) and `compose.yaml` (healthchecks, resource limits, `no-new-privileges`, `vendor` and `pgdata` in named volumes).
5. Installed Composer packages, generated the app key, migrated, ran the tests.

## Known gaps

- The project folder is under `C:\`. GDE-001 advises the WSL file system for speed and file watching.
- Sail was not used: our own `compose.yaml` follows the ADR-003 rules directly. ADR-003 still says "open" and needs a docs change.
