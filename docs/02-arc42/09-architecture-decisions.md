# 9. Architecture decisions

Each decision has its own record in the [ADR folder](../04-adr/README.md). Every record lists its
git evidence date in its More Information section.

| ADR | Title | Status | Date |
|-----|-------|--------|------|
| [0001](../04-adr/0001-use-markdown-architectural-decision-records.md) | Use Markdown Architectural Decision Records | accepted | 2026-09-06 |
| [0002](../04-adr/0002-hand-rolled-php-mvc-without-framework.md) | Hand-rolled PHP MVC without a framework | accepted | 2026-05-14 |
| [0003](../04-adr/0003-store-sessions-and-uploads-in-mysql.md) | Store sessions and uploads in MySQL | accepted | 2026-11-28 |
| [0004](../04-adr/0004-container-image-on-vercel-with-tidb-cloud.md) | Container image on Vercel with TiDB Cloud | accepted | 2026-11-28 |
| [0005](../04-adr/0005-idempotent-database-install-on-start.md) | Idempotent database install on container start | accepted | 2026-11-28 |
| [0006](../04-adr/0006-run-feature-tests-against-the-production-image.md) | Run feature tests against the production image in CI | accepted | 2026-11-28 |

Decisions that have no ADR yet, such as the Vanilla JavaScript front end and the PDO access
pattern, are listed in [solution strategy](04-solution-strategy.md), with the reason.
