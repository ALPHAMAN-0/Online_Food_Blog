# 4. Solution strategy

The key choices below shape the system. Each one links to its decision record.

| Area | Choice | Why | Decision |
|------|--------|-----|----------|
| Language and structure | PHP 8 with a hand-rolled MVC: one front controller, controller files, PDO models, PHP views | No framework to learn or upgrade; the README calls the project a course project (reason inferred) | [ADR-0002](../adr/0002-hand-rolled-php-mvc-without-framework.md) |
| Session and upload storage | MySQL tables for sessions and uploaded images when `SESSION_DRIVER=db` and `UPLOAD_DRIVER=db` | Serverless instances start fresh and have no lasting disk | [ADR-0003](../adr/0003-store-sessions-and-uploads-in-mysql.md) |
| Hosting | One PHP and Apache container image, run on Vercel's container runtime with TiDB Cloud | One image runs on Vercel, Render, Railway or a VPS | [ADR-0004](../adr/0004-container-image-on-vercel-with-tidb-cloud.md) |
| Database setup | Tables and demo data are created on container start, with a database lock | Safe for several instances starting at once, no manual step on deploy | [ADR-0005](../adr/0005-idempotent-database-install-on-start.md) |
| Data access | PDO with prepared statements, exceptions on error, emulated prepares off | Avoids SQL injection by default | Not recorded as an ADR (inferred: a common PHP default, see `MVC/config/db.php`) |
| Front end | Vanilla JavaScript and one CSS file, no build step | No Node toolchain needed to run or change the UI | Not recorded as an ADR (inferred from `README.md`) |
| Testing | PHPUnit 12.5 with unit, feature and live suites; CI runs them on push | Tests run both on `php -S` and against the production image | Not recorded as an ADR (see `phpunit.xml`) |

## Structure of the code

- All requests enter at `MVC/index.php`.
- Each route maps to one controller in `MVC/controllers/`.
- Controllers use models in `MVC/models/` and render views in `MVC/views/`.
- Shared helpers and config are in `MVC/config/`.
- Static files are in `MVC/public/`.

See [building block view](05-building-block-view.md) for the details.
