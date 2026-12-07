# alwaysdata Free demo runbook

**Status:** preparation only. This repository does not deploy to alwaysdata. The app runs directly on PHP; this guide does not require containers or a Node.js runtime on the host. The procedure below is for a future, manually approved demo with a new database and fictitious records.

## 1. Prepare the release locally

- Choose an exact Git commit that passed CI. Use the same commit for the PHP source and frontend build.
- With Node.js 22 and npm available locally, run `npm ci` and `npm run build`. The artifact must include `public/build/manifest.json` and all of `public/build/assets`.
- Upload the release source and built assets using SSH/SFTP. Do not upload `.env`, `.git`, `node_modules`, `public/hot`, local databases, logs, or any real financial data. Node.js is not needed at runtime.

## 2. Configure the demo account

- In [Web > Sites](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/), create a PHP site and point its document root at the project's `public/` directory, **never** at the project root. Use the included `.alwaysdata.net` address and [HTTPS](https://help.alwaysdata.com/en/docs/web-hosting/sites/ssl-tls/lets-encrypt/). Use PHP 8.3 for both the website and the SSH commands to match CI.
- Create a new [MariaDB database and dedicated database user](https://help.alwaysdata.com/en/docs/web-hosting/databases/mariadb/); confirm the account's engine version in the panel. CI covers MariaDB 11.8. If the demo account has a different version, test it before publishing the demo link.
- On the server, copy `.env.example` to a new private `.env` **once**, outside `public/`. Set the values below using the exact connection details from the panel. Do not reuse any old database, session cookie domain, or secrets.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_ACCOUNT.alwaysdata.net
APP_CALENDAR_TIMEZONE=America/Sao_Paulo
DB_CONNECTION=mariadb
DB_HOST=mysql-YOUR_ACCOUNT.alwaysdata.net
DB_PORT=3306
DB_DATABASE=DEMO_DATABASE_FROM_PANEL
DB_USERNAME=DEMO_USER_FROM_PANEL
DB_PASSWORD="REPLACE_ON_SERVER"
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

Keep `DB_URL` unset so it cannot override the demo database. With [Composer 2](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/packages/) and `pdo_mysql` enabled, run `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader` and `composer check-platform-reqs --no-dev`. Generate the app key with `php artisan key:generate --force` **only for a fresh demo with an empty APP_KEY**; never rotate a running instance's key as part of an update. Verify the demo database details before running `php artisan config:clear` and `php artisan migrate --force --no-interaction`. Ensure PHP can write to `storage/` and `bootstrap/cache/`. Never run `migrate:fresh`, `db:wipe`, or the test suite against a hosted database.

## 3. Validate before sharing the URL

- Verify HTTPS and secure session cookies. Confirm that `/up` and `/healthz` respond, routes such as `/login` load, and project files such as `/.env` are not publicly reachable. Check that the graph assets load.
- Use a dedicated sender and a test inbox you control for password recovery. Configure the [provider's SMTP settings](https://help.alwaysdata.com/en/docs/technical-specifications/login-details/) (`MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, port 465 when using its TLS endpoint). [Free accounts may have sending limits](https://help.alwaysdata.com/en/docs/admin-billing/profile/restricted-mode/). The default `log` mailer does not deliver email; do not treat a success message as proof of delivery. Keep the link private until end-to-end reset has been verified.
- Register a test account, sign in, and create, filter, edit, and delete sample expenses. Export the demo database and restore into a **second** empty database. Verify the restored sample records without overwriting the first database. Free plan [automatic backups](https://help.alwaysdata.com/en/docs/web-hosting/backups/) have three days of retention; keep a separate export if needed.
- If any check fails, do not update the portfolio link. Keep the change limited to the demo; production and old Render resources are outside this runbook.
