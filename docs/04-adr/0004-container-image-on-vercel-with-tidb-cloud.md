---
status: accepted
date: 2026-11-28
decision-makers: project maintainers
---

# Container image on Vercel with TiDB Cloud

## Context and Problem Statement

The app needs a PHP 8 runtime with Apache and the `pdo_mysql` extension, plus a MySQL-compatible
database. The live site must run on a free tier. How should the app be packaged and hosted?

## Decision Drivers

* A free tier for the app and the database.
* The same image should run on more than one host.
* A PHP version and extensions that the project controls.

## Considered Options

* One container image on Vercel's container runtime, with TiDB Cloud
* Classic shared PHP hosting with MySQL
* A VPS with a self-managed MySQL server

## Decision Outcome

Chosen option: "One container image on Vercel's container runtime, with TiDB Cloud", because a
container fixes the PHP version and extensions, the same image runs on Render, Railway or a VPS,
and both Vercel and TiDB Cloud have free tiers. The project ships one `Dockerfile.vercel` based
on `php:8.5-apache`, runs it on Vercel's container runtime, and uses a TiDB Cloud Starter
database in the same region. `vercel.json` pins the region to `sin1`.

### Consequences

* Good, because the image runs the same on Vercel, Docker and other hosts.
* Good, because the database is managed and free at the Starter tier. TLS is on by default for
  `*.tidbcloud.com` hosts (`MVC/config/db.php`).
* Bad, because deploys need the Vercel CLI, and the repo says to deploy from a copy without
  `.git` (`CLAUDE.md`).
* Bad, because the design depends on two free tiers, which may change their limits.
* Bad, because if the database and the function are in different regions, every query is
  slower. The region is set in `vercel.json` and in the TiDB setup steps in `README.md`.

### Confirmation

`Dockerfile.vercel` and `vercel.json` are in the repository. The CI job in
`.github/workflows/tests.yml` builds the image and runs the feature suite against it (see
[ADR-0006](0006-run-feature-tests-against-the-production-image.md)).

## Pros and Cons of the Options

### Classic shared PHP hosting with MySQL

* Good, because it is familiar, often cheap, and Apache and PHP are preset.
* Bad, because it is harder to match the PHP version and extensions (inferred).
* Bad, because it is not in the repo (inferred: the choice of a container is why it was not
  chosen).

### A VPS with a self-managed MySQL server

* Good, because it gives full control over the server and the database version.
* Bad, because the team maintains the server, the backups and the security updates (inferred).
* Neutral, because the README lists a VPS as one of several ways to run the same image.

## More Information

Backfilled on 2026-12-05 from the code and converted to MADR on 2026-12-06. Evidence:
`Dockerfile.vercel` (first added 2026-11-28), `vercel.json`, `MVC/config/db.php`, `CLAUDE.md`,
`README.md` (Deploying section). The original reasoning was not recorded; points marked
(inferred) are reconstructed. The date is the first commit that added `Dockerfile.vercel`.
