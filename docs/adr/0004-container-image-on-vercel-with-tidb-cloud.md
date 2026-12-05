# ADR-0004: Container image on Vercel with TiDB Cloud

**Date**: unknown
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown.

## Context
The app needs a PHP 8 runtime with Apache and the `pdo_mysql` extension, plus a
MySQL-compatible database. The live site must run on a free tier, and the README
says the same image should run on Render, Railway or a VPS. `vercel.json` pins the
region to `sin1`, and `Dockerfile.vercel` says Vercel builds it with its Container
runtime.

## Decision
We ship one `Dockerfile.vercel` image based on `php:8.5-apache`, run it on
Vercel's container runtime, and use a TiDB Cloud Starter database in the same
region.

## Alternatives Considered
### Alternative 1: Classic shared PHP hosting with MySQL
- **Pros**: Familiar. Often cheap. Apache and PHP are preset.
- **Cons**: Harder to match the PHP version and extensions. Not in the repo (inferred).
- **Why not**: (inferred) The team chose a container so the same image runs on several hosts.

### Alternative 2: A VPS with a self-managed MySQL server
- **Pros**: Full control over the server and the database version.
- **Cons**: The team maintains the server, the backups and the security updates.
- **Why not**: (inferred) The README lists a VPS only as one of several ways to run the same image.

## Consequences
### Positive
- The image runs the same on Vercel, Docker and other hosts.
- The database is managed and free at the Starter tier. TLS is on by default for `*.tidbcloud.com` hosts (`MVC/config/db.php`).
### Negative
- Deploys need the Vercel CLI, and the repo says to deploy from a copy without `.git` (`CLAUDE.md`).
- Depends on two free tiers, which may change their limits.
### Risks
- If the database and the function are in different regions, every query is slower. The region is set in `vercel.json` and in the TiDB setup steps in `README.md`.
