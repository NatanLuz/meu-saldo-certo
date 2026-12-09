# Meu Saldo Certo

A personal finance app for tracking income, expenses, and balances.

![Meu Saldo Certo dashboard](screenshots/dashboard.png)

## Features

- Account registration, login, password recovery, and profile management.
- Create, edit, and delete income and expense transactions with a date, amount, and category.
- Browse transactions with preset or custom dates applied before pagination.
- View your balance, income and expense totals, and a comparison chart on the dashboard.
- Filter by the last 7 or 30 calendar days (including today), current month, full history, or a custom date range. The history chart keeps months from different years separate.
- User-specific data and authorization that prevents changes to other users' transactions.
- Monthly travel and fitness expense cards, with shortcuts to record expenses or view matching transactions.
- Responsive interface with light and dark themes.

Open **Comparativo mensal** on the dashboard and select **Abrir relatório para imprimir**. The report uses equivalent days in both months; use the browser’s **Save as PDF** option to keep a copy.

The comparison also shows spending changes and the share of expenses in the largest category. Insights use the existing account totals, with no AI service or additional database queries.

See the [product roadmap](docs/product-roadmap.md) for planned improvements and release checks.

## Technologies

- PHP and Laravel
- MySQL
- Blade, Tailwind CSS, Alpine.js, and Vite
- Chart.js for the financial chart
- Docker and Docker Compose
- PHPUnit for testing

## Getting started with Docker

- Git
- Docker and Docker Compose

Clone the repository and create the local environment file:

```bash
git clone https://github.com/NatanLuz/meu-saldo-certo.git
cd meu-saldo-certo
cp .env.example .env
```

In PowerShell, use `Copy-Item .env.example .env` instead. For local HTTP access, update the following values in `.env`:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
SESSION_SECURE_COOKIE=false
```

Build the app image, then generate a key for this new local instance:

```bash
docker compose build app
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Copy the displayed value, including the `base64:` prefix, into `APP_KEY` in `.env`. Keep an existing key if you are restarting or updating an existing instance. Then start the services:

```bash
docker compose up -d
```

The application will be available at [http://localhost:8000](http://localhost:8000). Database migrations run when the application container starts, and MySQL data is stored in a Docker volume. This Compose file is for local development: the web port is bound to loopback and MySQL is not published. Create an account on the registration page to get started.

To stop the services:

```bash
docker compose down
```

## Local development without Docker

You will need PHP 8.2 or later with Laravel’s extensions (including `pdo_mysql`), Composer 2, Node.js 22.12+ and npm, and a MySQL 8 server. Create a database and configure its credentials in `.env`.

```bash
composer install
cp .env.example .env
```

In PowerShell, replace the copy command with `Copy-Item .env.example .env`. Set `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`, and `SESSION_SECURE_COOKIE=false`. Also update `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for your MySQL installation (for example, `DB_HOST=127.0.0.1`). Then run:

```bash
php artisan key:generate # New local installations only
php artisan migrate
npm ci
npm run dev
```

In another terminal, start the server:

```bash
php artisan serve
```

Visit [http://localhost:8000](http://localhost:8000). To build frontend assets for distribution, run `npm run build`.

## Tests

With Composer development dependencies installed and `pdo_sqlite` enabled, run:

```bash
php artisan test
```

The local suite uses an in-memory SQLite database and does not need a frontend build or a manually generated key. The quality workflow builds the frontend separately and runs the suite against disposable MySQL 8. The test bootstrap rejects existing SQLite files and nonlocal MySQL databases; only explicitly opted-in, disposable MySQL databases ending in `_test` are accepted. The suite covers authentication, profiles, the dashboard, and transactions, including validation and authorization.

### Browser tests

After installing PHP and npm dependencies, run the desktop and mobile Chromium tests on Linux or WSL:

```bash
npm run build
npx playwright install chromium
npm run test:browser
```

The browser suite uses a temporary SQLite database and serves the application on `127.0.0.1:8123`. It checks registration, sign-in, expense shortcuts, date filters, editing, deletion, and chart rendering in both themes with third-party requests blocked.

## Pre-deployment checklist

- Use a staging database with MySQL 8 and test a fresh migration and restoring a backup before changing production. Never point tests at production.
- Set `APP_CALENDAR_TIMEZONE` to the IANA timezone used for financial dates (defaults to `America/Sao_Paulo`). This controls the default transaction date and relative day/month filters, without changing stored dates or UTC timestamps. Custom date filters accept an open start or end; an invalid supplied date returns HTTP 422 without showing totals or transactions.
- Set the production `APP_KEY` in the environment and keep it stable across releases. Use `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, and secure session cookies.
- The Docker entrypoint fails closed if configuration or migrations fail. Coordinate migrations before running multiple app replicas.
- Use `/up` for process liveness and `/healthz` for database readiness. The readiness endpoint returns HTTP 503 when the database is unavailable.
- In staging, verify sign-in, password-reset mail, creating and editing an expense, date filters, and the Viagens/Academia cards. Keep a verified MySQL backup and a rollback plan before changing the public endpoint.

### Disposable staging smoke test

Run `bash tests/staging/run.sh` on Linux or WSL with Docker Compose, Python 3, and OpenSSL. The job also runs in GitHub Actions. It builds the production image, checks HTTPS through a reverse proxy and secure session cookies, completes password recovery using a local Mailpit mailbox, and verifies an account and expense after restoring a MySQL dump to a second test database.

The temporary TLS certificate and SQL dump are deleted with the test containers. No existing database, real email, or external endpoint is used. This does not replace public certificate, SMTP delivery, or backup retention checks on the eventual hosting platform.

## Screenshots

| Login | Transactions |
| --- | --- |
| ![Login page](screenshots/login.png) | ![Transaction list](screenshots/transacoes.png) |

| New transaction | Profile |
| --- | --- |
| ![New transaction form](screenshots/nova-transacao.png) | ![Profile page](screenshots/perfil.png) |

## Project structure

```text
app/                Controllers, models, validation, and authorization
database/           Migrations, factories, and seeders
resources/          Blade views, styles, and JavaScript
routes/             Application and authentication routes
screenshots/        Application screenshots
tests/              Automated tests
docker-compose.yml  Application and database services
```

## Author

**Natan Da Luz**

- [LinkedIn](https://www.linkedin.com/in/natandaluz/)
- [Portfolio](https://portfolionatan.vercel.app/)
- [Email](mailto:natandaluz01@gmail.com)
