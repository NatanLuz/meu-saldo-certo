# Meu Saldo Certo is a personal finance web application for tracking income and expenses, checking your balance, and reviewing financial activity over time.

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

## Technologies

- PHP and Laravel 
- MySQL
- Blade, Tailwind CSS, Alpine.js, and Vite
- Chart.js for the financial chart
- Docker and Docker Compose
- PHPUnit for testing

## Getting started with Docker

## Prerequisites

- Git
- Docker and Docker Compose

Clone the repository and navigate to the project directory. Then create the environment file:

```bash
cp .env.example .env
```

In PowerShell, use `Copy-Item .env.example .env` instead. For local HTTP access, update the following values in `.env`:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
SESSION_SECURE_COOKIE=false
```

Generate an application key:

```bash
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Copy the displayed value, including the `base64:` prefix, into `APP_KEY` in `.env`. Then start the services:

```bash
docker compose up -d --build
```

The application will be available at [http://localhost:8000](http://localhost:8000). Database migrations run when the application container starts, and MySQL data is stored in a Docker volume. Create an account on the registration page to get started.

To stop the services:

```bash
docker compose down
```

## Local development without Docker

You will need PHP 8.2 or later with the extensions required by Laravel and MySQL, Composer, Node.js, npm, and a MySQL server. Create a database and configure its credentials in `.env`.

```bash
composer install
cp .env.example .env
```

In PowerShell, replace the copy command with `Copy-Item .env.example .env`. Set `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`, and `SESSION_SECURE_COOKIE=false`. Also update `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` for your MySQL installation (for example, `DB_HOST=127.0.0.1`). Then run:

```bash
php artisan key:generate
php artisan migrate
npm install
npm run dev
```

In another terminal, start the server:

```bash
php artisan serve
```

Visit [http://localhost:8000](http://localhost:8000). To build frontend assets for distribution, run `npm run build`.

## Tests

With development dependencies installed and the PHP SQLite extension enabled, run:

```bash
php artisan test
```

The local test configuration defaults to an in-memory SQLite database. The quality workflow also runs the suite against a disposable MySQL 8 database. The suite covers authentication, profiles, the dashboard, and transactions, including validation and authorization.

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
