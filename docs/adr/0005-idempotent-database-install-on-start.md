# ADR-0005: Idempotent database install on container start

**Date**: unknown
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown.

## Context
Serverless instances start often, and several can start at the same time. A new
TiDB database starts empty. The team wants the tables and demo data created with
no manual step on deploy, and wants existing data left alone. `deploy/start.sh`
and `MVC/database/install.php` say the install is "safe on every start".

## Decision
`deploy/start.sh` runs `install.php --seed` with a 25 second timeout, then starts
Apache. The installer takes the MySQL lock `foodly_install`, creates the tables if
`users` is missing, creates the hosting tables, loads seed.sql only when `users`
is empty, and sets `ADMIN_PASSWORD` only right after a seed.

## Alternatives Considered
### Alternative 1: A manual SQL import, as in local setup
- **Pros**: Explicit. The operator sees each step.
- **Cons**: A manual step for each new database. Easy to forget on a new deploy.
- **Why not**: The README's deploy steps do not include a manual import, and the container starts on its own.

### Alternative 2: A migration tool such as Phinx or Doctrine Migrations
- **Pros**: Versioned migrations with history.
- **Cons**: Another dependency. More setup for a small schema.
- **Why not**: (inferred) The project keeps its dependencies to a few PHP extensions and PHPUnit.

## Consequences
### Positive
- A new database is ready after the first start, with no manual step.
- Parallel starts do not seed twice, because of the lock.
### Negative
- The install runs on every start, so start time includes a database check.
- Schema changes after the first install need SQL that runs by hand, because the installer skips existing tables.
### Risks
- If the install times out, Apache still starts and the app may fail on missing tables. See [risk R-09](../architecture/11-risks-and-technical-debt.md).
- `ADMIN_PASSWORD` is used only right after a seed unless `--reset-admin-password` is passed.
