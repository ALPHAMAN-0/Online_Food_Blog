# Requirements traceability matrix

Last updated: 2026-12-05.

## 1. Where the requirements come from

- **README.md** lists the features of the project, the four feature tasks, and the security measures.
- **MVC/database/schema.sql** and **README.md** name the extensions (restaurant reviews).
- **Inferred from code**: behaviour that the code shows but no document states. These are marked in the Source column.

Status legend:

| Status | Meaning |
|--------|---------|
| `Implemented` | The code does what the requirement says. Tests cover it, or the code path is clear from reading and no test is expected. |
| `Partial` | Some of the requirement is in code, and a gap is listed in section 4. |
| `Not implemented` | Described in the docs, but missing from the code. None found. |
| `Unverified` | Cannot be decided from static reading. None needed a status of this kind. |

Requirements ID prefixes: `FR` for functional, `NFR` for non-functional.

## 2. Main table

| ID | Requirement | Source | Design (arc42 / ADR) | Implementation | Verification | Status |
|----|-------------|--------|----------------------|----------------|--------------|--------|
| FR-01 | Visitor sees the home page | README.md | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/home/index.php`, `MVC/views/home/index.php` | `tests/Feature/PublicPagesTest.php` (testHomePage) | Implemented |
| FR-02 | Visitor browses restaurants and opens a restaurant page | README.md | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/restaurants/index.php`, `MVC/controllers/restaurants/show.php`, `MVC/models/Restaurant.php` | `tests/Feature/PublicPagesTest.php` (testRestaurantList, testRestaurantPage) | Implemented |
| FR-03 | Visitor opens a menu item and reads its reviews | Inferred from code | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/menu/show.php`, `MVC/views/menu/show.php`, `MVC/models/MenuItem.php` | `tests/Feature/PublicPagesTest.php` (testMenuItemPageWithReviews) | Implemented |
| FR-04 | Visitor searches and filters restaurants and menu items with AJAX | README.md (Task 3) | [§6](../architecture/06-runtime-view.md) | `MVC/controllers/api/search.php`, `MVC/public/js/search.js` | `tests/Feature/PublicPagesTest.php` (testSearchApi, testRestaurantListFilters) | Implemented |
| FR-05 | Visitor registers a member account | README.md (Task 1) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/controllers/auth/register.php`, `MVC/models/User.php` | `tests/Feature/AuthTest.php` (testRegisterPage, testRegisterValidation, testRegisterCreatesAMember) | Implemented |
| FR-06 | User logs in and logs out. Admins go to the dashboard after login. | README.md (Task 1) | [§6](../architecture/06-runtime-view.md), [§8](../architecture/08-crosscutting-concepts.md) | `MVC/controllers/auth/login.php`, `MVC/controllers/auth/logout.php`, `MVC/config/session.php` | `tests/Feature/AuthTest.php` (testMemberLogin, testAdminLoginGoesToDashboard, testLogout) | Implemented |
| FR-07 | "Remember Me" logs the user back in on a later visit | README.md (Task 1) | [§6](../architecture/06-runtime-view.md), [§8](../architecture/08-crosscutting-concepts.md) | `MVC/controllers/auth/login.php`, `MVC/config/session.php`, `MVC/models/User.php` | `tests/Feature/AuthTest.php` (testRememberMeLogsYouBackIn) | Implemented |
| FR-08 | Member views and updates name, email and profile photo | README.md (Task 1) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/profile/show.php`, `MVC/controllers/profile/update.php`, `MVC/views/profile/show.php` | `tests/Feature/ProfileTest.php` | Implemented |
| FR-09 | User changes the password | Inferred from code | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/profile/password.php`, `MVC/models/User.php` | `tests/Feature/ProfileTest.php` | Implemented |
| FR-10 | Member posts and deletes own review on a menu item (AJAX) | README.md (Task 3) | [§6](../architecture/06-runtime-view.md) | `MVC/controllers/api/reviews_add.php`, `MVC/controllers/api/reviews_delete.php`, `MVC/models/Review.php`, `MVC/public/js/reviews.js` | `tests/Feature/ReviewsApiTest.php` (testMemberAddsAReview, testDeleteOwnReview, testCannotDeleteOthersReview) | Implemented |
| FR-11 | Member posts and deletes own review on a restaurant (AJAX) | MVC/database/schema.sql (Task 3 extension) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/api/restaurant_reviews_add.php`, `MVC/controllers/api/restaurant_reviews_delete.php`, `MVC/models/RestaurantReview.php`, `MVC/public/js/restaurant_reviews.js` | `tests/Feature/ReviewsApiTest.php` | Implemented |
| FR-12 | Member creates, edits and deletes food experience posts | README.md (Task 4) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/foodexperience/create.php`, `MVC/controllers/foodexperience/edit.php`, `MVC/controllers/foodexperience/delete.php`, `MVC/models/FoodPost.php`, `MVC/views/foodexperience/form.php` | `tests/Feature/FoodExperienceTest.php` | Implemented |
| FR-13 | Member or admin comments on food experience posts, and comments can be deleted | README.md (Task 4) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/api/foodexp_comment_add.php`, `MVC/controllers/api/foodexp_comment_delete.php`, `MVC/models/FoodComment.php`, `MVC/public/js/foodexp.js` | `tests/Feature/FoodExperienceTest.php` | Implemented |
| FR-14 | Admin sees the dashboard | README.md (Task 2) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/admin/dashboard.php`, `MVC/views/admin/dashboard.php` | `tests/Feature/AdminTest.php` | Implemented |
| FR-15 | Admin creates, edits and deletes restaurants | README.md (Task 2) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/admin/restaurants_list.php`, `MVC/controllers/admin/restaurants_form.php`, `MVC/controllers/admin/restaurants_delete.php`, `MVC/models/Restaurant.php` | `tests/Feature/AdminTest.php` | Implemented |
| FR-16 | Admin creates, edits and deletes menu items with an image | README.md (Task 2) | [§5](../architecture/05-building-block-view.md), [§8](../architecture/08-crosscutting-concepts.md) | `MVC/controllers/admin/menu_list.php`, `MVC/controllers/admin/menu_form.php`, `MVC/controllers/admin/menu_delete.php`, `MVC/models/MenuItem.php` | `tests/Feature/AdminTest.php`, `tests/Feature/FileUploadDriverTest.php` | Implemented |
| FR-17 | Admin lists members and removes member accounts | README.md (Task 4) | [§5](../architecture/05-building-block-view.md) | `MVC/controllers/admin/members.php`, `MVC/controllers/admin/members_delete.php`, `MVC/models/User.php` | `tests/Feature/AdminTest.php` | Implemented |
| FR-18 | Admin removes reviews, restaurant reviews, food experience posts and comments | README.md (Task 4, moderation) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/controllers/api/admin_review_delete.php`, `MVC/controllers/api/admin_restaurant_review_delete.php`, `MVC/controllers/api/admin_post_delete.php`, `MVC/controllers/api/admin_comment_delete.php` | `tests/Feature/ReviewsApiTest.php` (testAdminDeletesAnyReview), `tests/Feature/FoodExperienceTest.php` | Implemented |
| FR-19 | Images are JPEG or PNG, up to 2 MB, stored on disk or in MySQL | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md), [ADR-0003](../adr/0003-store-sessions-and-uploads-in-mysql.md) | `MVC/config/helpers.php`, `MVC/controllers/media/show.php` | `tests/Feature/FileUploadDriverTest.php`, `tests/Feature/ProfileTest.php` | Implemented |
| FR-20 | Unknown pages and missing records return 404 | Inferred from code | [§5](../architecture/05-building-block-view.md) | `MVC/index.php`, `MVC/controllers/restaurants/show.php`, `MVC/controllers/menu/show.php` | `tests/Feature/PublicPagesTest.php` (testUnknownPageIs404, testMissingRestaurantIs404, testMissingMenuItemIs404) | Implemented |
| NFR-01 | Passwords are stored as hashes and checked with `password_verify` | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/models/User.php`, `MVC/controllers/auth/login.php`, `MVC/controllers/auth/register.php` | `tests/Unit/Models/UserTest.php` | Implemented |
| NFR-02 | All database access uses PDO prepared statements | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/config/db.php`, `MVC/models/User.php`, `MVC/models/Restaurant.php` | None (no automated test) | Implemented |
| NFR-03 | A CSRF token is checked on every form and AJAX write, and deletes use POST | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/config/session.php`, `MVC/config/helpers.php`, `MVC/public/js/reviews.js` | `tests/Feature/AuthTest.php` (testLoginNeedsCsrfToken), `tests/Feature/ReviewsApiTest.php` (testReviewNeedsCsrf), `tests/Feature/FoodExperienceTest.php` | Partial (see gaps G-1 and G-2) |
| NFR-04 | Session cookies are HttpOnly, SameSite=Lax, and Secure over HTTPS | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/config/session.php`, `MVC/config/helpers.php` | `tests/Feature/AuthTest.php` (testSessionCookieFlags) | Implemented |
| NFR-05 | The session id changes at login | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/controllers/auth/login.php` | None (no automated test) | Implemented |
| NFR-06 | Output is escaped with `e()` | README.md (Security) | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/config/helpers.php`, `MVC/views/` | None (no automated test) | Implemented |
| NFR-07 | Sessions and uploads can be kept in MySQL, so the app works on hosts with no lasting disk | README.md (Deploying) | [§7](../architecture/07-deployment-view.md), [ADR-0003](../adr/0003-store-sessions-and-uploads-in-mysql.md) | `MVC/config/session_handler.php`, `MVC/config/helpers.php`, `MVC/database/hosting.sql`, `Dockerfile.vercel` | `tests/Unit/Models/DbSessionHandlerTest.php`, `tests/Feature/AuthTest.php` (testSessionsAreStoredInTheDatabase). No test for the database upload driver was found. | Partial (see gap G-3) |
| NFR-08 | The container creates tables and demo data on an empty database and leaves existing data alone | README.md (Deploying) | [§7](../architecture/07-deployment-view.md), [ADR-0005](../adr/0005-idempotent-database-install-on-start.md) | `deploy/start.sh`, `MVC/database/install.php`, `MVC/database/Installer.php` | `tests/Unit/InstallerTest.php`, `tests/Feature/ProductionServerTest.php` | Implemented |
| NFR-09 | If the database cannot be reached, visitors see a 503 page after about 10 seconds | Inferred from code | [§8](../architecture/08-crosscutting-concepts.md), [§10](../architecture/10-quality-requirements.md) | `MVC/config/db.php` | None (no automated test) | Implemented |
| NFR-10 | The production image does not serve source or config files, and sends security headers | README.md (Security), `deploy/apache.conf` | [§7](../architecture/07-deployment-view.md), [§8](../architecture/08-crosscutting-concepts.md) | `deploy/apache.conf`, `deploy/php.ini`, `Dockerfile.vercel` | `tests/Feature/ProductionServerTest.php` (testSourceFilesAreNotServed, testSecurityHeaders) | Implemented |
| NFR-11 | PHP and MySQL use the same configured time zone | Inferred from code | [§8](../architecture/08-crosscutting-concepts.md) | `MVC/config/db.php`, `Dockerfile.vercel` | `tests/Unit/DbConfigTest.php` | Implemented |

## 3. Coverage summary

- Requirements: 31 in total, 20 functional (FR) and 11 non-functional (NFR).
- With automated tests: 27 of 31. All 20 FR have a test path, and 7 of the 11 NFR do.
- Without automated tests: 4 (NFR-02, NFR-05, NFR-06, NFR-09).
- Partial: 2 (NFR-03, NFR-07).
- Not implemented: 0 found in the code.

## 4. Gaps

Requirements without tests:

- NFR-02 Prepared statements. Checked by reading the models only.
- NFR-05 Session id change at login. No test name mentions it.
- NFR-06 Output escaping. Checked by reading the helper, not each view.
- NFR-09 503 page when the database is down. Only the code and its comment.

Partial requirements:

- **G-1 (NFR-03):** `MVC/controllers/auth/logout.php` works on GET and has no CSRF check ([R-01](../architecture/11-risks-and-technical-debt.md)).
- **G-2 (NFR-03):** The AJAX delete controllers under `MVC/controllers/api/` do not check the HTTP method. The README says deletes accept only POST or DELETE ([R-02](../architecture/11-risks-and-technical-debt.md)).
- **G-3 (NFR-07):** No automated test for the database upload driver (`UPLOAD_DRIVER=db`) was found in the test names read ([R-10](../architecture/11-risks-and-technical-debt.md)).

Documented but missing from the code:

- `README.md` Option A says to run `docker compose up`. No docker-compose.yml file is in the repo ([R-05](../architecture/11-risks-and-technical-debt.md)).

Verification detail not confirmed:

- The test files call the admin API routes in general. The per-endpoint tests for admin deletion of restaurant reviews and of comments were not confirmed by reading the test bodies (FR-18).
