# ADR-0003: Store sessions and uploads in MySQL

**Date**: unknown
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown.

## Context
The live site runs on Vercel's container runtime. Each request can run on a new
instance, and an instance has no disk that lasts. The code comment in
`MVC/config/session_handler.php` says a session file in `/tmp` "would be gone on
the next request". Uploaded menu and profile images must also survive restarts.
The database is already in use, so a second store would add a service.

## Decision
We store PHP sessions in the `app_sessions` table when `SESSION_DRIVER=db`, and
uploaded images in the `app_uploads` table when `UPLOAD_DRIVER=db`. The image
sets both values. Images are served by `MVC/controllers/media/show.php`.

## Alternatives Considered
### Alternative 1: Files on disk for sessions and uploads
- **Pros**: No code and no extra table. This is the PHP default.
- **Cons**: Lost when the instance changes. Logins fail after a new instance starts.
- **Why not**: The runtime has no disk that lasts (`README.md` Deploying section).

### Alternative 2: Object storage and a session cache service
- **Pros**: Scales to many instances and large files. Usual for production.
- **Cons**: Another account and service to run and pay for. More configuration.
- **Why not**: (inferred) The project uses one free database tier and no other service appears in the code.

## Consequences
### Positive
- Logins and images work on any instance.
- The image needs no volume or disk configuration.
### Negative
- Every request reads and writes the session table. Images count against the database size.
- The `app_uploads` table holds `MEDIUMBLOB` data, so the database grows with each upload. Uploads are capped at 2 MB.
### Risks
- The database upload path has no automated test found in the test names read. The disk path is tested (`tests/Feature/FileUploadDriverTest.php`).
- `MVC/config/session_handler.php` uses a session lifetime of 86400 seconds. Cleanup depends on PHP's session garbage collection settings, which the repo does not set.
