# 2. Architecture constraints

Purpose: list the fixed choices the design must respect, so a reader knows what cannot change
without a new decision.

## Technical constraints

| Constraint | Source |
|------------|--------|
| PHP 8 with no web framework; hand-rolled MVC | `README.md` (Tech stack), [ADR-0002](../04-adr/0002-hand-rolled-php-mvc-without-framework.md) |
| Container image uses PHP 8.5 with Apache | `Dockerfile.vercel`, `.github/workflows/tests.yml` |
| `composer.json` requires PHP 8.2 or newer and pins the platform to 8.3.0 (see [risk R-07](11-risks-and-technical-debt.md)) | `composer.json` |
| PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring` (runtime); `curl`, `gd` (development) | `composer.json`, `Dockerfile.vercel` |
| MySQL 5.7 or newer, or MariaDB; TiDB Cloud Starter (MySQL-compatible) on the live site; MySQL 8.4 in CI | `README.md`, `.github/workflows/tests.yml`, `CLAUDE.md` |
| No lasting disk on serverless instances, so sessions and uploads go to the database | `README.md` (Deploying section), `Dockerfile.vercel`, [ADR-0003](../04-adr/0003-store-sessions-and-uploads-in-mysql.md) |
| Vercel region is `sin1` (Singapore) | `vercel.json` |
| Vanilla JavaScript, no build step, no jQuery | `README.md` (Tech stack) |
| Upload limit is 2 MB per image, JPEG or PNG only | `MVC/config/helpers.php` (`UPLOAD_MAX_BYTES`, `upload_image`) |
| PHP request body limit is 4 MB, below Vercel's 4.5 MB request limit | `deploy/php.ini` |
| Apache sends every non-file request to `MVC/index.php` | `deploy/apache.conf`, `MVC/.htaccess` |

## Organisational and convention constraints

| Constraint | Source |
|------------|--------|
| `MVC/database/schema.sql` is the shared schema and is not changed. Hosting-only tables go in `MVC/database/hosting.sql`. | `MVC/database/schema.sql` (header), `MVC/database/hosting.sql` (header), `CLAUDE.md` |
| Delete actions are POST requests with a CSRF check, never GET links | `CLAUDE.md`, `MVC/config/helpers.php` (`require_post`) |
| Each public page is a controller file, a view file and a route branch in `MVC/index.php` | `ARCHITECTURE.md`, `MVC/index.php` |
| Routes are matched in `MVC/index.php` with `if` and `elseif` branches | `MVC/index.php` |
| Deploy with the Vercel CLI from a copy of the repository without `.git` | `CLAUDE.md` |
| The app was built in four feature tasks | `README.md` (Feature map) |
| Licence is marked `proprietary` | `composer.json` |

## Conventions for the code

- The bootstrap order in the front controller is `MVC/config/helpers.php`, then
  `MVC/config/db.php`, then `MVC/config/session.php` (`MVC/index.php`).
- Output is escaped with the `e()` helper. Pages build links with `url()` and `asset()`.
- Controllers check access, validate input, call models, then render a view or return JSON.

**Evidence:** `README.md`, `composer.json`, `phpunit.xml`, `Dockerfile.vercel`, `deploy/php.ini`,
`deploy/apache.conf`, `vercel.json`, `MVC/config/helpers.php`, `MVC/database/schema.sql`, `CLAUDE.md`
