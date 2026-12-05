---
status: accepted
date: 2026-11-28
decision-makers: project maintainers
---

# Run feature tests against the production image in CI

## Context and Problem Statement

The app is deployed as one Apache and PHP container image. The PHP built-in server used for most
tests does not apply the Apache site configuration. Source files must not be served, security
headers must be sent, and the image must start. How should the test suite cover the image that is
actually deployed?

## Decision Drivers

* Test the artifact that is deployed, not only a development server.
* Keep the normal test run fast.
* Use only the services CI already provides.

## Considered Options

* Run the feature suite against the production image, and the other suites on the built-in server
* Run every test only on the PHP built-in server
* No automated test run; tests are run by hand

## Decision Outcome

Chosen option: "Run the feature suite against the production image, and the other suites on the
built-in server", because the image-level checks (source files not served, security headers, a
clean container log) can only fail on the real image, and the built-in server keeps the rest of
the run quick. The GitHub Actions job runs the unit and feature suites with `vendor/bin/phpunit`,
then builds `Dockerfile.vercel`, runs it on port 8088, and runs the feature suite with
`APP_URL` set. It fails if the container log has a PHP fatal, warning or deprecation.

### Consequences

* Good, because `ProductionServerTest` checks source-file blocking and security headers on the
  image that is deployed.
* Good, because a PHP warning in the container fails the job.
* Bad, because the job builds the image and takes longer (inferred).
* Bad, because the job needs a MySQL service and a host-gateway setting so the container can reach
  the test database (inferred from `.github/workflows/tests.yml`).

### Confirmation

`.github/workflows/tests.yml` contains both steps. `tests/Feature/ProductionServerTest.php`
skips its tests unless `APP_URL` is set, so the image-level checks run only in the image job.
`phpunit.xml` defines the `unit`, `feature` and `live` suites.

## Pros and Cons of the Options

### Run every test only on the PHP built-in server

* Good, because it is fast and needs no image build.
* Bad, because the Apache rules and the production PHP settings are not tested.

### No automated test run

* Good, because there is no CI cost.
* Bad, because regressions are found by hand, or not at all (inferred).

## More Information

Backfilled on 2026-12-06 from the code. Evidence: `.github/workflows/tests.yml` (first added
2026-11-28), `phpunit.xml`, `tests/Support/AppServer.php`, `tests/Feature/ProductionServerTest.php`.
The original reasoning was not recorded; points marked (inferred) are reconstructed. The date is
the first commit that added the CI workflow.
