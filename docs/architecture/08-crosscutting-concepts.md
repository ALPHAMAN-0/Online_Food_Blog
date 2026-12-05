# 8. Crosscutting concepts

## Authentication and sessions

- Sessions start in `app_session_start` (`MVC/config/session.php`), only for web
  requests, not the command line.
- Cookies: `HttpOnly`, `SameSite=Lax`, path `/`, and `Secure` when the request
  is HTTPS. HTTPS is also detected behind a proxy through `X-Forwarded-Proto`
  (`is_https` in `MVC/config/helpers.php`).
- `session.use_strict_mode` and `use_only_cookies` are on.
- Login regenerates the session id (`session_regenerate_id(true)` in
  `MVC/controllers/auth/login.php`).
- "Remember Me" stores a random 32-byte token in a cookie for 30 days. The
  database holds only its SHA-256 hash (`set_remember_token` in `MVC/models/User.php`).
- Passwords are hashed with `password_hash` (default algorithm, bcrypt per
  `README.md`) and checked with `password_verify`.
- With `SESSION_DRIVER=db`, `DbSessionHandler` (`MVC/config/session_handler.php`)
  keeps sessions in `app_sessions` for 86400 seconds.

## Authorization

Access checks are in each controller. The helpers are in `MVC/config/session.php`.

| Helper | Rule |
|--------|------|
| `require_login` | Any logged-in user; otherwise redirect to the login page with a flash message |
| `require_admin` | Admin role; otherwise HTTP 403 |
| `require_member` | Member role; otherwise HTTP 403 |
| `is_member` and `is_admin` checks in API files | Return JSON 403 |
| Owner checks | `owned_by` in each model, so users delete only their own content |

Admins can delete review and post content through the admin API routes.
Admin accounts cannot be removed through the member removal page: `delete_user`
only deletes rows with role `member`.

## CSRF protection

- `csrf_token` creates a 64-character hex token in the session.
- Every form and every AJAX write sends it. Forms use `csrf_field()`. AJAX calls
  send it in the `X-CSRF-Token` header (`MVC/public/js/reviews.js`).
- `csrf_check` compares with `hash_equals`. A mismatch returns JSON 403 for API
  paths and a plain 403 page for others.
- Delete pages also call `require_post`, which returns 405 for non-POST requests.

## Input validation

Validation happens in each controller on the server. Examples:

- Names up to 100 characters, emails up to 150 and valid by `filter_var`
  (`MVC/controllers/auth/register.php`, `MVC/controllers/profile/update.php`).
- Passwords at least 8 characters, and a matching confirmation.
- Post titles up to 200 characters; review comments between 1 and 500 characters.
- Post type must be `restaurant`, `food` or `both`.
- Images: 2 MB at most, MIME type checked with `finfo` as JPEG or PNG, and the
  folder name must match `^[a-z]+$` (`upload_image` in `MVC/config/helpers.php`).

## Output escaping

The `e()` helper runs `htmlspecialchars` with `ENT_QUOTES` (`MVC/config/helpers.php`).
The README's security section says all output is escaped with it. Not every
view was checked line by line.

## Persistence

- One PDO connection per request, made in `MVC/config/db.php`. Errors throw
  exceptions, fetch mode is associative, and emulated prepares are off.
- Models use `prepare` with bound parameters. Raw `query` calls only run fixed SQL
  with no user input (for example `SELECT COUNT(*)`).
- Schema: 7 app tables in `MVC/database/schema.sql`, with foreign keys and cascade
  deletes. Hosting tables `app_sessions` and `app_uploads` are in `MVC/database/hosting.sql`.
- Uploads: with `UPLOAD_DRIVER=db` the image bytes go into `app_uploads` and are
  served by `MVC/controllers/media/show.php` with a one-year cache header.
  Otherwise they go to `MVC/public/uploads/`.

## Error handling

- `MVC/index.php` sets an exception handler. It logs the error with `error_log`,
  returns HTTP 500, and returns a short JSON error for API paths and a short
  HTML page for others. No stack trace is shown.
- Database connection failure: HTTP 503 with a short message. The host and user
  are not shown (`MVC/config/db.php`). The connection timeout is 10 seconds.
- Unknown routes return HTTP 404 with a page (`MVC/index.php`).
- Missing restaurants, menu items and food posts return 404. The feature tests
  check this (`tests/Feature/PublicPagesTest.php`).

## Logging

There is no logging library. The app writes with `error_log`. In the image,
`log_errors` is on and `display_errors` is off (`deploy/php.ini`). Apache writes its
own error and access logs (`deploy/apache.conf`).

## Configuration

All settings come from environment variables. Defaults are in code for local use
only. See the names in [deployment view](07-deployment-view.md).

## HTTP headers

`deploy/apache.conf` sets `X-Content-Type-Options: nosniff`,
`X-Frame-Options: SAMEORIGIN` and `Referrer-Policy: strict-origin-when-cross-origin`.
The image also sets `expose_php` off.

## Time

`APP_TIMEZONE` sets PHP's default time zone and the MySQL session time zone. The
image sets it to Asia/Dhaka. Timestamps use `TIMESTAMP` columns with
`CURRENT_TIMESTAMP` defaults. `nice_date()` formats them for display.

## Internationalisation

Not applicable: no translation files or language switch were found in the code
that was read. The UI text is written in English in the views.
