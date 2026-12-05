# 7. Deployment view

## Build and run

The production image is built from `Dockerfile.vercel`. The same file works for
Vercel's container runtime and for any Docker host.

| Step | What happens | Source |
|------|--------------|--------|
| Base | `php:8.5-apache` | `Dockerfile.vercel` |
| PHP | Installs `pdo_mysql`; copies the production php.ini and `deploy/php.ini` (display errors off, 4M upload limit) | `Dockerfile.vercel`, `deploy/php.ini` |
| Apache | Enables `rewrite` and `headers`; installs `deploy/apache.conf` as the site; listens on `${PORT}` | `Dockerfile.vercel`, `deploy/apache.conf` |
| App | Copies `MVC/` to /var/www/html/ in the image; makes the uploads folder writable for `www-data` | `Dockerfile.vercel` |
| Start | Runs `foodly-start` (`deploy/start.sh`): install step, then `apache2-foreground` | `deploy/start.sh` |
| Defaults | `PORT=80`, `SESSION_DRIVER=db`, `UPLOAD_DRIVER=db`, `APP_TIMEZONE` set to Asia/Dhaka | `Dockerfile.vercel` |

Apache's site config serves files only from `MVC/public/` directly. Every other
path goes to `MVC/index.php`. PHP is turned off in `MVC/public/` (`deploy/apache.conf`).

```mermaid
flowchart TD
    Dev["Maintainer"] -->|vercel deploy prod from copy without git| VC["Vercel container runtime"]
    VC -->|builds Dockerfile.vercel| Img["Container image"]
    Img -->|start| Start["foodly-start"]
    Start --> Inst["install.php --seed"]
    Start --> Apache["Apache on PORT"]
    Apache --> PHP["PHP 8.5 app in var www html"]
    PHP -->|PDO with TLS| TiDB["TiDB Cloud Starter"]
    User["Browser"] -->|HTTPS| VC
```

## Vercel project

- `vercel.json` sets the region to `sin1` and nothing else.
- `.vercelignore` leaves out `vendor`, `tests/`, `.github/`, PNG and Markdown
  files, except `README.md`. The image only copies `MVC/` and `deploy/`.
- `CLAUDE.md` says to deploy from a copy without `.git`.
- `README.md` (Deploying section) says to set the framework preset to Container
  once, then run `vercel deploy --prod`.

## CI

`.github/workflows/tests.yml` runs on every push and pull request:

1. Starts MySQL 8.4 as a service on port 3399.
2. Sets up PHP 8.5 with `pdo_mysql`, `fileinfo`, `mbstring`, `curl` and `gd`.
3. Runs `composer install`, then vendor/bin/phpunit (unit and feature suites).
4. Builds `Dockerfile.vercel`, runs it on port 8088, and runs the feature suite against it.
5. Fails if the container log has a PHP fatal, warning or deprecation.

## Environment variables

Names only. Values are set in the host's environment, never in the repo.

| Name | Read by | Purpose |
|------|---------|---------|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `MVC/config/db.php` | Database connection; defaults are `127.0.0.1`, `3306`, `online_food_blog`, `root`, empty password |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `MVC/config/db.php` | Alternative names for the same settings |
| `TIDB_HOST`, `TIDB_PORT`, `TIDB_DATABASE`, `TIDB_USER`, `TIDB_PASSWORD` | `MVC/config/db.php` | Names set by the TiDB Cloud Vercel integration |
| `DATABASE_URL` | `MVC/config/db.php` | One-line MySQL URL; overrides the settings above |
| `DB_SSL`, `DB_SSL_CA` | `MVC/config/db.php` | TLS on or off, and the CA file path; TLS is on by default for `*.tidbcloud.com` hosts |
| `APP_TIMEZONE` | `MVC/config/db.php` | PHP and MySQL time zone |
| `SESSION_DRIVER` | `MVC/config/session.php` | `db` stores sessions in MySQL; any other value uses PHP's default |
| `UPLOAD_DRIVER` | `MVC/config/helpers.php` | `db` stores images in MySQL; any other value writes to `MVC/public/uploads/` |
| `ADMIN_PASSWORD` | `MVC/database/install.php` | Admin password set after the first seed |
| `AUTO_INSTALL` | `deploy/start.sh` | Set to `0` to skip the install step on start |
| `PORT` | `Dockerfile.vercel`, `deploy/apache.conf` | Port Apache listens on (image default `80`) |
| `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USER`, `TEST_DB_PASS`, `TEST_DB_NAME` | `phpunit.xml`, `tests/Support/TestDatabase.php` | Throwaway MySQL for tests |
| `APP_URL` | `phpunit.xml` | Run feature tests against a running server |
| `LIVE_URL`, `LIVE_ADMIN_PASSWORD` | `tests/Live/LiveSiteTest.php` | End-to-end check of a deployed site |

## Local runs

`README.md` lists three ways to run the app. Commands are copied from there and
were not run for these docs.

- PHP built-in server: `cd MVC` then `php -S localhost:8000`. Needs a MySQL database set up with `MVC/database/schema.sql` and `MVC/database/seed.sql`, or the command php MVC/database/install.php --seed.
- Apache (XAMPP or MAMP): point the document root to `MVC/` so `MVC/.htaccess` applies.
- Docker: `docker build -f Dockerfile.vercel -t foodly .` then `docker run -p 8080:80` with the `DB_*` variables set. The README's `docker compose` route needs a docker-compose.yml file, which is not in the repo. See [risks](11-risks-and-technical-debt.md).
