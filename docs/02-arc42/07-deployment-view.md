# 7. Deployment view

Purpose: show where Foodly runs, how the image is built and started, and which settings the
host must provide. The diagram is in [C4 Deployment](../03-c4-model/05-deployment.md).

## Build and run

The production image is built from `Dockerfile.vercel`. The same file works for Vercel's container
runtime and for any Docker host.

| Step | What happens | Source |
|------|--------------|--------|
| Base | `php:8.5-apache` | `Dockerfile.vercel` |
| PHP | Installs `pdo_mysql`; uses the production php.ini and adds `deploy/php.ini` (display errors off, 4 MB upload limit) | `Dockerfile.vercel`, `deploy/php.ini` |
| Apache | Enables `rewrite` and `headers`; installs `deploy/apache.conf` as the site; listens on `${PORT}` | `Dockerfile.vercel`, `deploy/apache.conf` |
| App | Copies `MVC/` to `/var/www/html/` in the image; makes `public/uploads` writable for `www-data` | `Dockerfile.vercel` |
| Start | Runs `foodly-start` (`deploy/start.sh`): the install step, then `apache2-foreground` | `deploy/start.sh` |
| Defaults | `PORT=80`, `SESSION_DRIVER=db`, `UPLOAD_DRIVER=db`, `APP_TIMEZONE=Asia/Dhaka` | `Dockerfile.vercel` |

Apache serves files only from `MVC/public/` directly. Every other path goes to `MVC/index.php`, and
PHP is turned off under `MVC/public/` (`deploy/apache.conf`).

## Vercel project

- `vercel.json` sets the region to `sin1` and nothing else.
- `.vercelignore` leaves out `vendor`, `tests/`, `.github/`, PNG and Markdown files, except
  `README.md`. The image copies only `MVC/` and `deploy/`.
- `CLAUDE.md` says to deploy from a copy without `.git`.
- `README.md` (Deploying section) says to set the framework preset to Container once, then run
  `vercel deploy --prod`.

## Environments

- **Live:** Vercel project, with TiDB Cloud Starter as the database. Configured through the
  environment variables below. Not described further in the repository.
- **Local:** see "Local runs" below.
- **CI:** GitHub Actions, see below. It builds the image and runs the tests against it.

## CI

`.github/workflows/tests.yml` runs on every push and pull request:

1. Starts MySQL 8.4 as a service on port 3399.
2. Sets up PHP 8.5 with `pdo_mysql`, `fileinfo`, `mbstring`, `curl` and `gd`.
3. Runs `composer install`, then `vendor/bin/phpunit` (unit and feature suites, on the built-in server).
4. Builds `Dockerfile.vercel`, runs it on port 8088, and runs the feature suite against it.
5. Fails if the container log has a PHP fatal, warning or deprecation.

## Environment variables

Names only. Values are set in the host's environment, never in the repository.

| Name | Read by | Purpose |
|------|---------|---------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `MVC/config/db.php` | Database connection. Defaults: `127.0.0.1`, `3306`, `online_food_blog`, `root`, empty password (local use only) |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `MVC/config/db.php` | Alternative names for the same settings |
| `TIDB_HOST`, `TIDB_PORT`, `TIDB_DATABASE`, `TIDB_USER`, `TIDB_PASSWORD` | `MVC/config/db.php` | Names set by the TiDB Cloud Vercel integration |
| `DATABASE_URL` | `MVC/config/db.php` | One-line MySQL URL; overrides the settings above |
| `DB_SSL`, `DB_SSL_CA` | `MVC/config/db.php` | TLS on or off, and the CA file path. TLS is on by default for `*.tidbcloud.com` hosts |
| `APP_TIMEZONE` | `MVC/config/db.php` | PHP and MySQL time zone |
| `SESSION_DRIVER` | `MVC/config/session.php` | `db` stores sessions in MySQL; any other value uses PHP's default |
| `UPLOAD_DRIVER` | `MVC/config/helpers.php` | `db` stores images in MySQL; any other value writes to `MVC/public/uploads/` |
| `ADMIN_PASSWORD` | `MVC/database/install.php` | Admin password set after the first seed (see [NFR-13](../05-rtm/README.md#non-functional-requirements)) |
| `AUTO_INSTALL` | `deploy/start.sh` | The install step runs when this is `1` (the default). Any other value skips it |
| `PORT` | `Dockerfile.vercel`, `deploy/apache.conf` | Port Apache listens on (image default `80`) |
| `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USER`, `TEST_DB_PASS`, `TEST_DB_NAME`, `TEST_DB_SSL` | `phpunit.xml`, `tests/Support/TestDatabase.php` | Throwaway MySQL for tests |
| `APP_URL` | `phpunit.xml`, `tests/Support/AppServer.php` | Run feature tests against a running server instead of starting `php -S` |
| `LIVE_URL`, `LIVE_ADMIN_PASSWORD` | `tests/Live/LiveSiteTest.php` | End-to-end check of a deployed site |

## Local runs

`README.md` gives two options. The commands were copied from there and were not run for these docs.

- **Docker (Option A):** `docker compose up -d --build`. The repository has no `docker-compose.yml`
  file, so this command fails as written (see [risk R-05](11-risks-and-technical-debt.md)). The
  image itself can be built with `docker build -f Dockerfile.vercel -t foodly .` and run with
  `docker run -p 8080:80` and the `DB_*` variables set.
- **Local PHP and MySQL (Option B):** load `MVC/database/schema.sql` and `MVC/database/seed.sql`,
  or run `php MVC/database/install.php --seed`. Then start the PHP built-in server with
  `cd MVC` and `php -S localhost:8000`, or point Apache's document root at `MVC/` so that
  `MVC/.htaccess` applies.

**Evidence:** `Dockerfile.vercel`, `deploy/start.sh`, `deploy/apache.conf`, `deploy/php.ini`,
`vercel.json`, `.vercelignore`, `.github/workflows/tests.yml`, `MVC/config/db.php`,
`MVC/config/session.php`, `MVC/config/helpers.php`, `MVC/database/install.php`, `README.md`,
`CLAUDE.md`, `phpunit.xml`
