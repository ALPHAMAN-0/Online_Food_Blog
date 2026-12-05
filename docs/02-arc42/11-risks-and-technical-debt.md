# 11. Risks and technical debt

Purpose: list the known gaps, highest priority first. Each item notes its evidence. Items marked
(inferred) come from reading the code and config, not from a run. Impact is an estimate.

| ID | Risk or debt | Evidence | Impact | Suggested mitigation |
|----|--------------|----------|--------|----------------------|
| R-01 | Logout works on GET and has no CSRF check, so another site can log a user out | `MVC/controllers/auth/logout.php` (no `csrf_check` or POST check) | Low | Make logout a POST form with `csrf_field()` and `require_post()` |
| R-02 | AJAX delete endpoints do not check the HTTP method (inferred) | `MVC/controllers/api/reviews_delete.php` and the other delete files in `MVC/controllers/api/` call `csrf_check()` only. `MVC/public/js/reviews.js` sends DELETE. | Low: a valid token and the owner check still apply | Add an explicit method check (DELETE or POST) to each API delete file |
| R-03 | The local Apache setup with `MVC/.htaccess` serves existing real files directly, so SQL and config files under `MVC/database/` and `MVC/config/` may be readable over HTTP (inferred) | `MVC/.htaccess` passes existing files and folders through. The container's `deploy/apache.conf` does not have this gap, and `ProductionServerTest` checks it. | Medium for local Apache or XAMPP setups, which `README.md` documents | Add deny rules for the config, database, models and controllers folders in `MVC/.htaccess`, and check that `MVC/database/seed.sql` is not served |
| R-04 | No login rate limiting | `MVC/controllers/auth/login.php` checks the password on each request, with no counter or delay | Medium: password guessing is possible | Limit attempts per account and per IP, for example with a short table in MySQL |
| R-05 | `README.md` Option A runs `docker compose`, but there is no `docker-compose.yml` file. `.gitignore` also ignores `Dockerfile`, `docker-compose.yml` and `docker/`, so a compose file added later would be ignored. | `README.md` Option A, `.gitignore` | Medium for new contributors: the documented local route fails | Add the compose file and change `.gitignore`, or change the README |
| R-06 | Demo account passwords are printed in the README, and the live admin password is kept private | `README.md` (seeded accounts section) | Low: demo data only | Keep `ADMIN_PASSWORD` set on every host. Do not reuse demo passwords. |
| R-07 | PHP version mismatch: `composer.json` pins the platform to 8.3.0, while the image and CI use PHP 8.5 | `composer.json` (`config.platform`), `Dockerfile.vercel`, `.github/workflows/tests.yml` | Low to medium: dependency resolution targets 8.3 | Align the platform pin with 8.5, or remove the pin |
| R-08 | The database has no migration history. Hosting changes are `CREATE TABLE IF NOT EXISTS` only, and `MVC/database/schema.sql` must not change. | `MVC/database/schema.sql`, `MVC/database/hosting.sql` | Medium: later schema changes need manual SQL on each database | Add a versioned migration folder, and keep `MVC/database/schema.sql` as the baseline |
| R-09 | The install can time out while Apache still starts. The app may then run without its tables and return errors. | `deploy/start.sh` (25 second timeout; prints a message and continues), `MVC/database/Installer.php` (`lock_timeout` 20 seconds) | Medium: errors after a slow or failed database start | Add a health check that fails when the tables are missing, and alert on it |
| R-10 | Coverage of the disk upload driver and file sessions rests on one test file. The database driver is used by the main feature suite. | `tests/Feature/FileUploadDriverTest.php` (`testMenuImageIsSavedInPublicUploads`, `testFileSessionsWork`), `tests/Support/AppServer.php` (`UPLOAD_DRIVER=db`) | Low: a change to the disk path could break unnoticed if that file is not run | Keep `FileUploadDriverTest` in the feature suite and add an upload test for the disk path in the default suite |
| R-11 | Restaurant search passes `%` and `_` from user input into `LIKE` unescaped (inferred from `MVC/models/Restaurant.php`) | `MVC/models/Restaurant.php` (`search`) | Low: wildcards in a search return extra matches | Escape `%` and `_` before building the pattern |
| R-12 | Two PNG diagrams in the repository (`folder_structure.png`, `system_architecture.png`) were not reviewed. They may not match the code. | Repository root | Low | Review the diagrams and update or remove them |
| R-13 | The time zone is `Asia/Dhaka` in the image by default. Deployers in other zones must set `APP_TIMEZONE`. | `Dockerfile.vercel` | Low | Document it in the deploy steps |

## Technical debt summary

- Routing is a long `if` and `elseif` chain in `MVC/index.php` with 38 branches. Each new route is
  one more branch.
- Login and role checks are repeated in each controller, not in one place. Missing one is easy.
- Controllers mix validation, data access and HTML output in one file. Tests have to run the whole
  stack over HTTP.

**Evidence:** the files named in each row, `MVC/index.php`, `tests/Support/AppServer.php`
