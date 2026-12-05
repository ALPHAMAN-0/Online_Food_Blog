# 10. Quality requirements

## Quality tree

```mermaid
flowchart TD
    Q["Quality of Foodly"] --> S["Security"]
    Q --> A["Availability"]
    Q --> D["Deployability"]
    Q --> T["Testability"]
    S --> S1["Accounts and passwords"]
    S --> S2["Forms and AJAX protected from CSRF"]
    S --> S3["Only owners and admins change content"]
    A --> A1["Sessions survive instance changes"]
    A --> A2["Friendly message when DB is down"]
    D --> D1["Runs as one container image"]
    D --> D2["Empty database gets schema and demo data on start"]
    T --> T1["Unit feature and live suites"]
    T --> T2["CI runs tests against the image"]
```

## Quality scenarios

| ID | Quality | Scenario | Measure | Verified by |
|----|---------|----------|---------|-------------|
| QS-01 | Security | A review is posted without a CSRF token | Response is HTTP 403 with JSON `CSRF token mismatch` | `tests/Feature/ReviewsApiTest.php` (`testReviewNeedsCsrf`) |
| QS-02 | Security | A member tries to delete another member's review | Response is HTTP 403 and the review stays | `tests/Feature/ReviewsApiTest.php` (`testCannotDeleteOthersReview`) |
| QS-03 | Availability | The next request lands on a new instance after login | The user stays logged in, because the session is in `app_sessions` | `tests/Feature/AuthTest.php` (`testSessionsAreStoredInTheDatabase`) |
| QS-04 | Deployability | A new, empty database is used when the container starts | Tables are created and demo data loaded; the install step ends within 25 seconds or Apache starts without it | `tests/Unit/InstallerTest.php`, `tests/Feature/ProductionServerTest.php` |
| QS-05 | Availability | The database cannot be reached | Visitors get HTTP 503 with a short message, after at most about 10 seconds | Code in `MVC/config/db.php`; no automated test found |
| QS-06 | Security | A visitor requests a file that is not meant to be public, such as a config file | The request goes to the router, and the source file is not sent | `tests/Feature/ProductionServerTest.php` (`testSourceFilesAreNotServed`) |

## Performance

Not applicable: the repo has no performance targets, load tests or timing
measurements.
