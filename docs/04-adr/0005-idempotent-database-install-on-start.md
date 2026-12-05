---
status: accepted
date: 2026-11-28
decision-makers: project maintainers
---

# Idempotent database install on container start

## Context and Problem Statement

Serverless instances start often, and several can start at the same time. A new TiDB database
starts empty. Tables and demo data should be created on deploy with no manual step, and existing
data must be left alone. How should the database be prepared on start?

## Decision Drivers

* No manual step for a new database.
* Parallel starts must not seed the data twice.
* Existing data is never changed by a start.

## Considered Options

* Run an idempotent installer on each container start, under a database lock
* A manual SQL import, as in local setup
* A migration tool such as Phinx or Doctrine Migrations

## Decision Outcome

Chosen option: "Run an idempotent installer on each container start, under a database lock",
because a new database is ready after the first start with no manual step, and the lock stops
two instances from seeding at once. `deploy/start.sh` runs `install.php --seed` with a 25 second
timeout, then starts Apache. The installer takes the MySQL lock `foodly_install`, creates the
tables if `users` is missing, creates the hosting tables, loads `seed.sql` only when `users` is
empty, and sets the admin password from `ADMIN_PASSWORD` only right after a seed.

### Consequences

* Good, because a new database is ready after the first start.
* Good, because parallel starts do not seed twice, because of the lock.
* Bad, because the install runs on every start, so start time includes a database check.
* Bad, because schema changes after the first install need SQL that runs by hand, since the
  installer skips existing tables.
* Bad, because if the install times out, Apache still starts and the app may fail on missing
  tables (see [risk R-09](../02-arc42/11-risks-and-technical-debt.md)).
* Bad, because `ADMIN_PASSWORD` is used only right after a seed, unless
  `--reset-admin-password` is passed.

### Confirmation

`tests/Unit/InstallerTest.php` checks that an install on an existing database changes nothing
(`testInstallOnAnExistingDatabaseChangesNothing`), that the admin password is left alone on an
existing database, that a fresh seed gets the configured admin password, and that an install
waits when another instance holds the lock (`testInstallDoesNotRunWhileAnotherInstanceIsInstalling`).
`tests/Feature/ProductionServerTest.php` checks the container.

## Pros and Cons of the Options

### A manual SQL import, as in local setup

* Good, because it is explicit and the operator sees each step.
* Bad, because it is a manual step for each new database, and it is easy to forget on a new
  deploy.
* Neutral, because the README deploy steps do not include a manual import, and the container
  starts on its own.

### A migration tool such as Phinx or Doctrine Migrations

* Good, because migrations are versioned and have a history.
* Bad, because it is another dependency and more setup for a small schema (inferred).

## More Information

Backfilled on 2026-12-05 from the code and converted to MADR on 2026-12-06. Evidence:
`deploy/start.sh` (first added 2026-11-28), `MVC/database/install.php`,
`MVC/database/Installer.php` (`lock_timeout` 20 seconds), `tests/Unit/InstallerTest.php`. The
original reasoning was not recorded; points marked (inferred) are reconstructed. The date is the
first commit that added `deploy/start.sh`.
