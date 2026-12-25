## Meu Saldo Certo

A personal finance app to track income, expenses, and your balance. It helps you answer three everyday questions: where did my money go, how much is left, and am I close to my spending limit?

Record income and expenses, set a monthly limit for a category, and use the dashboard to see what is left. Compare the same number of days across two months, or filter your transaction history and export those same results to a spreadsheet.

[See the dashboard demo](#dashboard-demo) · [Run locally](#local-development) · [Read about CSV export](#csv-export)

## Dashboard demo

![Meu Saldo Certo dashboard showing an Educação budget of R$ 100,25, with R$ 80,20 spent and R$ 20,05 remaining](screenshots/dashboard-budget-alert.png)

*Screenshot from the running app with fictional data.*

The budget alert appears at **80% of the monthly category limit**. In this example, spending **R$ 80,19** against an Educação budget of **R$ 100,25** shows no alert; **R$ 80,20** does. The [automated threshold test](tests/Feature/MonthlyBudgetAlertsTest.php) checks that one-cent boundary and distinguishes reaching the limit from exceeding it.

## Features

- Account registration, login, password recovery, and profile management.
- Create, edit, and delete income and expense transactions with a date, amount, and category.
- Suggest existing categories for each transaction type while allowing new names. Reuse an exact name within the account and type, without rewriting previous transactions.
- Search transactions by category name or exact amount, combined with preset or custom dates. The filters apply before pagination and carry over to CSV export.
- View your balance, income and expense totals, and a comparison chart on the dashboard.
- Filter by the last 7 or 30 calendar days (including today), current month, full history, or a custom date range. The history chart keeps months from different years separate.
- User-specific data and authorization that prevents changes to other users' transactions.
- Monthly travel and fitness expense cards, with shortcuts to record expenses or view matching transactions.
- Monthly spending limits by category, with progress, exact remaining or excess amounts, and dashboard alerts from 80% of the limit.
- Responsive interface with light and dark themes.

Open **Comparativo mensal** on the dashboard and select **Abrir relatório para imprimir**. The report uses equivalent days in both months; use the browser’s **Save as PDF** option to keep a copy.

The comparison also shows spending changes and the share of expenses in the largest category. Insights use the existing account totals, with no AI service or additional database queries.

See the [product roadmap](docs/product-roadmap.md) for planned improvements and release checks.

## Technologies

- PHP and Laravel
- MySQL 8 or MariaDB 11.8
- Blade, Tailwind CSS, Alpine.js, and Vite
- Chart.js for the financial chart
- PHPUnit for testing

## Local development

Requirements: Git, PHP 8.2+ with Laravel's extensions (including `pdo_mysql`), Composer 2, Node.js 22.12+ with npm, and a running MySQL 8 or MariaDB 11.8 instance.

```bash
git clone https://github.com/NatanLuz/meu-saldo-certo.git
cd meu-saldo-certo
composer install
cp .env.example .env
```

For PowerShell, use `Copy-Item .env.example .env`. Create a fresh local database and a dedicated database user, then set the actual connection details in `.env`:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
SESSION_SECURE_COOKIE=false
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=meu_saldo_certo
DB_USERNAME=meu_saldo_certo
DB_PASSWORD="YOUR_LOCAL_PASSWORD"
```

Use `DB_CONNECTION=mariadb` if you run MariaDB. Do not reuse production credentials.

```bash
php artisan key:generate # New local installations only
php artisan migrate
npm ci
npm run build
php artisan serve
```

Visit [http://127.0.0.1:8000](http://127.0.0.1:8000). To rebuild assets automatically while editing the frontend, run `npm run dev` in a second terminal instead of the one-off build.

## Tests

With Composer development dependencies installed and `pdo_sqlite` enabled, run:

```bash
php artisan test
```

The local suite uses an in-memory SQLite database and does not need a frontend build or a manually generated key. GitHub Actions builds the frontend and provisions disposable MySQL 8 and MariaDB 11.8 services for tests. That CI infrastructure is not needed to install or run the project locally. The test bootstrap rejects SQLite files and nonlocal SQL servers. MySQL and MariaDB require a loopback TCP connection, a dedicated non-root user, a disposable database name ending in `_test`, and `RUN_MYSQL_TESTS=1`. The suite covers authentication, profiles, the dashboard, and transactions, including validation and authorization.

### Browser tests

After installing PHP and npm dependencies, run the desktop and mobile Chromium tests on Linux or WSL:

```bash
npm run build
npx playwright install chromium
npm run test:browser
```

The browser suite uses a temporary SQLite database and serves the application on `127.0.0.1:8123`. It checks registration, sign-in, expense shortcuts, date filters, editing, deletion, and chart rendering in both themes with third-party requests blocked.

## Pre-deployment checklist

For a future standalone PHP/MariaDB demo, see the [alwaysdata Free runbook](docs/alwaysdata-demo.md). No workflow in this repository publishes the site.

- Use a staging database with the same engine and version as the planned host and test a fresh migration and restoring a backup before changing production. Never point tests at production.
- Set `APP_CALENDAR_TIMEZONE` to the IANA timezone used for financial dates (defaults to `America/Sao_Paulo`). This controls the default transaction date and relative day/month filters, without changing stored dates or UTC timestamps. Custom date filters accept an open start or end; an invalid supplied date returns HTTP 422 without showing totals or transactions.
- Set the production `APP_KEY` in the environment and keep it stable across releases. Use `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, and secure session cookies.
- Run migrations explicitly and stop the release if any fail. Coordinate database changes before switching the active release.
- Use `/up` for process liveness and `/healthz` for database readiness. The readiness endpoint returns HTTP 503 when the database is unavailable.
- In staging, verify sign-in, password-reset mail, creating and editing an expense, date filters, and the Viagens/Academia cards. Keep a verified MySQL backup and a rollback plan before changing the public endpoint.

## CSV export

On the transactions page, filter by date, a category name (or part of it), or an exact amount. Decimal comma and decimal point are both accepted without thousands separators. Select **Exportar CSV** to download the same filtered results. The file includes all matching entries from the signed-in account, across all pages, and keeps the active travel or fitness filter. It uses UTF-8, semicolon separators, ISO dates and a decimal comma for amounts in BRL. If the filters match no entries, the file contains only its headers.

Use **Prévia de importação CSV** to check a file without saving any transactions or categories. It validates the app's own export format and flags possible duplicates. See the [CSV preview guide](docs/csv-import-preview.md) for supported files and limits.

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
docs/               Optional deployment documentation
```

## Author

**Natan Da Luz**

- [LinkedIn](https://www.linkedin.com/in/natandaluz/)
- [Portfolio](https://portfolionatan.vercel.app/)
- [Email](mailto:natandaluz01@gmail.com)
