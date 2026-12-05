# Architecture Decision Records

This folder records the significant technical decisions of Foodly in the
[MADR](https://adr.github.io/madr/) format: one file per decision, numbered, never deleted.

| ADR | Title | Status | Date |
|-----|-------|--------|------|
| [0001](0001-use-markdown-architectural-decision-records.md) | Use Markdown Architectural Decision Records | accepted | 2026-09-06 |
| [0002](0002-hand-rolled-php-mvc-without-framework.md) | Hand-rolled PHP MVC without a framework | accepted | 2026-05-14 |
| [0003](0003-store-sessions-and-uploads-in-mysql.md) | Store sessions and uploads in MySQL | accepted | 2026-11-28 |
| [0004](0004-container-image-on-vercel-with-tidb-cloud.md) | Container image on Vercel with TiDB Cloud | accepted | 2026-11-28 |
| [0005](0005-idempotent-database-install-on-start.md) | Idempotent database install on container start | accepted | 2026-11-28 |
| [0006](0006-run-feature-tests-against-the-production-image.md) | Run feature tests against the production image in CI | accepted | 2026-11-28 |

ADRs 0002 to 0006 were reconstructed from the code on 2026-12-05 and 2026-12-06. Each one
says which git commit is its date. The original decisions were not recorded, so points marked
`(inferred)` are reconstructions. ADR 0001 replaces the 2026-12-05 record in the old Nygard
format.

## Adding a decision

1. Copy [template.md](template.md) to the next free number: `NNNN-short-title.md`.
2. Fill it in with `status: proposed` and include it in the same commit (or pull request) as the
   code change.
3. Set `status: accepted` when the change lands, and add a row to this table and to
   [arc42 section 9](../02-arc42/09-architecture-decisions.md).
4. To change an accepted decision, write a new ADR and set the old one to
   `superseded by ADR-NNNN`. Do not edit the old ADR's content.
