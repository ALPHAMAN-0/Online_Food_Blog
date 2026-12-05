# 2. Architecture constraints

## Technical constraints

| Constraint | Source |
|------------|--------|
| PHP 8, with no web framework; hand-rolled MVC | `README.md` Tech stack |
| Production image uses PHP 8.5 with Apache | `Dockerfile.vercel`, `.github/workflows/tests.yml` |
| `composer.json` requires PHP 8.2 or newer and pins the platform to 8.3.0 | `composer.json` |
| PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring` (runtime); `curl`, `gd` (dev) | `composer.json`, `Dockerfile.vercel` |
| MySQL 5.7+ or MariaDB; TiDB Cloud Starter (MySQL compatible) in the live site; MySQL 8.4 in tests | `README.md`, `.github/workflows/tests.yml` |
| No lasting disk on serverless instances, so sessions and uploads go to MySQL | `README.md` Deploying section, `Dockerfile.vercel` |
| Vercel function region is `sin1` (Singapore) | `vercel.json` |
| Vanilla JavaScript, no build step, no jQuery | `README.md` Tech stack |
| Upload limit is 2 MB per image, JPEG or PNG only | `MVC/config/helpers.php` (`UPLOAD_MAX_BYTES`, `upload_image`) |
| PHP body limit is 4M to match Vercel's 4.5 MB request limit | `deploy/php.ini` |
| Apache must route all non-file requests to `MVC/index.php` | `deploy/apache.conf`, `MVC/.htaccess` |

## Organisational and convention constraints

| Constraint | Source |
|------------|--------|
| `MVC/database/schema.sql` is the shared schema and must not be changed. Hosting-only tables go in `MVC/database/hosting.sql`. | `MVC/database/schema.sql` header, `MVC/database/hosting.sql` header, `CLAUDE.md` |
| Delete actions are POST requests with a CSRF check, never GET links | `CLAUDE.md`, `MVC/controllers/admin/restaurants_delete.php` |
| Each public page is a controller file, a view file and a route branch in `MVC/index.php` | `ARCHITECTURE.md` section 7 |
| Routes are matched in `MVC/index.php` with `if` and `elseif` branches | `MVC/index.php` |
| Deploy with the Vercel CLI from a copy of the repo without `.git` | `CLAUDE.md` |
| Feature work was split into four feature tasks | `README.md` Feature map |
| License is marked `proprietary` | `composer.json` |

## Conventions for the code

- The config bootstrap order is `MVC/config/helpers.php`, then `MVC/config/db.php`, then `MVC/config/session.php`
  (`ARCHITECTURE.md` section 6).
- Output is escaped with the `e()` helper. Pages use `url()` and `asset()` to
  build links.
