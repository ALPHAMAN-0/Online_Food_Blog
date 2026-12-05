---
status: accepted
date: 2026-11-28
decision-makers: project maintainers
---

# Store sessions and uploads in MySQL

## Context and Problem Statement

The live site runs on Vercel's container runtime. Each request can run on a new instance, and an
instance has no disk that lasts. A session file in `/tmp` would be gone on the next request
(`MVC/config/session_handler.php`). Uploaded menu and profile images must also survive restarts.
Where should sessions and uploaded images be kept?

## Decision Drivers

* Logins and images must work on any instance.
* No extra service or account to run.
* The database is already in use.

## Considered Options

* Store sessions and uploads in MySQL tables
* Store sessions and uploads as files on disk
* Object storage and a separate session cache service

## Decision Outcome

Chosen option: "Store sessions and uploads in MySQL tables", because the runtime has no lasting
disk, the database is already in use, and no other service is needed. The code stores PHP
sessions in `app_sessions` when `SESSION_DRIVER=db`, and uploaded images in `app_uploads` when
`UPLOAD_DRIVER=db`. The container image sets both values. Images are served by
`MVC/controllers/media/show.php`.

### Consequences

* Good, because logins and images work on any instance.
* Good, because the image needs no volume or disk configuration.
* Bad, because every request reads and writes the session table. Images count against the
  database size.
* Bad, because the `app_uploads` table holds `MEDIUMBLOB` data, so the database grows with each
  upload. Uploads are capped at 2 MB.
* Bad, because session cleanup runs through PHP's garbage collector. The code sets
  `session.gc_maxlifetime` to 86400 and the handler ignores sessions older than that. The
  garbage collection probability is not set in the repo, so PHP's default applies (inferred).

### Confirmation

`MVC/config/session.php` selects `DbSessionHandler` when `SESSION_DRIVER` is `db`, and
`tests/Feature/AuthTest.php` (`testSessionsAreStoredInTheDatabase`) checks that sessions are
written to the database. The database upload path runs in the main feature suite, because the
test server is started with `UPLOAD_DRIVER=db` (`tests/Support/AppServer.php`). The disk path
is tested in `tests/Feature/FileUploadDriverTest.php`.

## Pros and Cons of the Options

### Files on disk for sessions and uploads

* Good, because there is no code and no extra table. This is the PHP default.
* Bad, because files are lost when the instance changes, so logins fail after a new instance
  starts.

### Object storage and a session cache service

* Good, because it scales to many instances and large files, and is usual for production.
* Bad, because it needs another account and service, to run and to pay for, and more
  configuration.
* Neutral, because the project uses one free database tier and no other service appears in the
  code (inferred: this is why it was not chosen).

## More Information

Backfilled on 2026-12-05 from the code and converted to MADR on 2026-12-06. Evidence:
`MVC/database/hosting.sql` (first added 2026-11-28), `MVC/config/session.php`,
`MVC/config/session_handler.php`, `MVC/config/helpers.php` (`upload_driver`),
`MVC/controllers/media/show.php`, `Dockerfile.vercel`, `README.md` (Deploying section). The
original reasoning was not recorded; points marked (inferred) are reconstructed. The date is the
first commit that added `MVC/database/hosting.sql`.
