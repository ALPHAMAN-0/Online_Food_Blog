# 10. Quality requirements

Purpose: turn the quality goals from section 1 into checkable scenarios.

## Quality tree

```mermaid
flowchart LR
    Q["Quality of Foodly"] --> S["Security"]
    Q --> A["Reliability"]
    Q --> D["Portability and deployability"]
    Q --> T["Maintainability"]
    S --> QS1["QS-01 CSRF on review posts"]
    S --> QS2["QS-02 Owner-only deletes"]
    S --> QS6["QS-06 Source files not served"]
    A --> QS3["QS-03 Login survives instance change"]
    A --> QS5["QS-05 Friendly message when DB is down"]
    D --> QS4["QS-04 Empty database gets schema and demo data"]
    T --> QS7["QS-07 Tests run on the image in CI"]
```

## Quality scenarios

Each scenario is written as source, stimulus and response. The measure is taken from the code or a
test. If the repository states no number, the measure says so.

| ID | Quality | Scenario | Measure | Verified by | Related requirement |
|----|---------|----------|---------|-------------|---------------------|
| QS-01 | Security | A review is posted without a CSRF token | HTTP 403 with JSON `CSRF token mismatch.` | `tests/Feature/ReviewsApiTest.php` (`testReviewNeedsCsrf`) | NFR-03 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| QS-02 | Security | A member tries to delete another member's review | HTTP 403 and the review stays | `tests/Feature/ReviewsApiTest.php` (`testCannotDeleteOthersReview`) | FR-10 ([RTM](../05-rtm/README.md#functional-requirements)) |
| QS-03 | Reliability | The next request lands on a new instance after login | The user stays logged in, because the session is in `app_sessions` | `tests/Feature/AuthTest.php` (`testSessionsAreStoredInTheDatabase`) | NFR-07 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| QS-04 | Portability | A new, empty database is used when the container starts | Tables are created and demo data loaded. The install step has a 25 second timeout (`deploy/start.sh`). | `tests/Unit/InstallerTest.php`, `tests/Feature/ProductionServerTest.php` | NFR-08 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| QS-05 | Reliability | The database cannot be reached | HTTP 503 with a short message. The connect timeout is 10 seconds (`MVC/config/db.php`). | No automated test; code in `MVC/config/db.php` | NFR-09 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| QS-06 | Security | A visitor requests a source or config file, such as `/config/db.php` | HTTP 404 with the page-not-found text | `tests/Feature/ProductionServerTest.php` (`testSourceFilesAreNotServed`) | NFR-10 ([RTM](../05-rtm/README.md#non-functional-requirements)) |
| QS-07 | Maintainability | A change is pushed | The unit and feature suites run in CI, and the feature suite runs against the built image. A PHP warning in the container log fails the job. | `.github/workflows/tests.yml` | NFR-10, see [ADR-0006](../04-adr/0006-run-feature-tests-against-the-production-image.md) |

## Performance

Not applicable: the repository has no performance targets, load tests or timing measurements.

**Evidence:** `tests/Feature/ReviewsApiTest.php`, `tests/Feature/AuthTest.php`,
`tests/Feature/ProductionServerTest.php`, `tests/Unit/InstallerTest.php`, `MVC/config/db.php`,
`deploy/start.sh`, `.github/workflows/tests.yml`
