# 4. Solution strategy

Purpose: name the main choices and how they meet the quality goals in section 1.

| Goal or problem | Approach | Decision |
|-----------------|----------|----------|
| Small, traceable code | PHP 8 with a hand-rolled MVC: one front controller, controller files, PDO model classes, PHP views | [ADR-0002](../04-adr/0002-hand-rolled-php-mvc-without-framework.md) |
| Serverless instances have no lasting disk | Sessions in `app_sessions` and uploaded images in `app_uploads` when `SESSION_DRIVER=db` and `UPLOAD_DRIVER=db` | [ADR-0003](../04-adr/0003-store-sessions-and-uploads-in-mysql.md) |
| Hosting on a free tier, same image elsewhere | One PHP and Apache container image, run on Vercel's container runtime with TiDB Cloud | [ADR-0004](../04-adr/0004-container-image-on-vercel-with-tidb-cloud.md) |
| No manual database step on deploy | Tables and demo data are created on container start, under a database lock | [ADR-0005](../04-adr/0005-idempotent-database-install-on-start.md) |
| Tests cover what is deployed | Unit and feature suites on the built-in server; the feature suite also runs against the image | [ADR-0006](../04-adr/0006-run-feature-tests-against-the-production-image.md) |
| Safe database access | PDO with prepared statements, exceptions on error, emulated prepares off (`MVC/config/db.php`) | Not recorded as an ADR (inferred: a common PHP default) |
| Simple front end | Vanilla JavaScript and one CSS file, no build step | Not recorded as an ADR (inferred from `README.md`) |

## How the quality goals are met

- **Security (goal 1):** hashed passwords, prepared statements, CSRF checks on forms and AJAX
  writes, owner checks on deletes, session cookie flags. See [section 8](08-crosscutting-concepts.md).
- **Serverless operation (goal 2):** state lives in MySQL, and the start script prepares the
  database. See [section 7](07-deployment-view.md).
- **Simplicity (goal 3):** no framework and no build step. The routing is one file.
- **Testing (goal 4):** PHPUnit, with `tests/Unit`, `tests/Feature` and `tests/Live`.

## Structure of the code

- All requests enter at `MVC/index.php`.
- Each route maps to one controller in `MVC/controllers/`.
- Controllers use models in `MVC/models/` and render views in `MVC/views/`.
- Shared helpers and configuration are in `MVC/config/`.
- Static files are in `MVC/public/`.

See the [building block view](05-building-block-view.md) for details, and
[C4 Level 2](../03-c4-model/02-container.md) for the containers.

**Evidence:** `MVC/index.php`, `MVC/config/db.php`, `MVC/config/session.php`, `Dockerfile.vercel`,
`phpunit.xml`, `README.md`
