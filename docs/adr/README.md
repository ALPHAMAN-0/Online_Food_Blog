# Architecture Decision Records

| ADR | Title | Status | Date |
|-----|-------|--------|------|
| [0001](0001-record-architecture-decisions.md) | Record architecture decisions | accepted | 2026-12-05 |
| [0002](0002-hand-rolled-php-mvc-without-framework.md) | Hand-rolled PHP MVC without a framework | accepted | unknown |
| [0003](0003-store-sessions-and-uploads-in-mysql.md) | Store sessions and uploads in MySQL | accepted | unknown |
| [0004](0004-container-image-on-vercel-with-tidb-cloud.md) | Container image on Vercel with TiDB Cloud | accepted | unknown |
| [0005](0005-idempotent-database-install-on-start.md) | Idempotent database install on container start | accepted | unknown |

Records 0002 to 0005 were reconstructed from the code on 2026-12-05. Their
dates are unknown because the repo does not show when each decision was made.

To add a decision, copy [template.md](template.md) to the next number, fill it
in, and add a row here. Never rewrite an accepted record. To change a decision,
write a new record that supersedes it, and mark the old one as superseded.
