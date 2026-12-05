# Requirements Traceability Matrix

Requirements come from three places: the feature list and security and deployment sections of
`README.md`, the feature routes and validations in the code, and the tests that check them. Each row
was traced against commit `f755e9e` on 2026-12-06. Rows whose source is "Inferred from code" are
behaviour the code shows but no document states.

**Status legend:** `Implemented` (code exists and does what the requirement says) ·
`Partial` (some of it exists) · `Not implemented` (stated but missing in code) ·
`Unverified` (code exists, but reading it cannot tell whether it works) · `Removed`
(dropped, kept for history).

## Functional requirements

| ID | Requirement | Source | Design | Implementation | Verification | Status |
|----|-------------|--------|--------|----------------|--------------|--------|
| FR-01 | Visitor sees the home page | `README.md` | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/home/index.php`, `MVC/views/home/index.php` | `tests/Feature/PublicPagesTest.php` (testHomePage) | Implemented |
| FR-02 | Visitor browses restaurants and opens a restaurant page | `README.md` | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/restaurants/index.php`, `MVC/controllers/restaurants/show.php`, `MVC/models/Restaurant.php` | `tests/Feature/PublicPagesTest.php` (testRestaurantList, testRestaurantPage) | Implemented |
| FR-03 | Visitor opens a menu item and reads its reviews | Inferred from code | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/menu/show.php`, `MVC/views/menu/show.php`, `MVC/models/MenuItem.php` | `tests/Feature/PublicPagesTest.php` (testMenuItemPageWithReviews) | Implemented |
| FR-04 | Visitor searches and filters restaurants and menu items with AJAX | `README.md` (Task 3) | [§6](../02-arc42/06-runtime-view.md) | `MVC/controllers/api/search.php`, `MVC/public/js/search.js` | `tests/Feature/PublicPagesTest.php` (testSearchApi, testRestaurantListFilters) | Implemented |
| FR-05 | Visitor registers a member account | `README.md` (Task 1) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/controllers/auth/register.php`, `MVC/models/User.php` | `tests/Feature/AuthTest.php` (testRegisterPage, testRegisterValidation, testRegisterCreatesAMember) | Implemented |
| FR-06 | User logs in and logs out. Admins go to the dashboard after login. | `README.md` (Task 1) | [§6](../02-arc42/06-runtime-view.md), [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/controllers/auth/login.php`, `MVC/controllers/auth/logout.php`, `MVC/config/session.php` | `tests/Feature/AuthTest.php` (testMemberLogin, testAdminLoginGoesToDashboard, testLogout) | Implemented |
| FR-07 | "Remember Me" logs the user back in on a later visit | `README.md` (Task 1) | [§6](../02-arc42/06-runtime-view.md), [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/controllers/auth/login.php`, `MVC/config/session.php`, `MVC/models/User.php` | `tests/Feature/AuthTest.php` (testRememberMeLogsYouBackIn) | Implemented |
| FR-08 | Member views and updates name, email and profile photo | `README.md` (Task 1) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/profile/show.php`, `MVC/controllers/profile/update.php`, `MVC/views/profile/show.php` | `tests/Feature/ProfileTest.php` | Implemented |
| FR-09 | User changes the password | Inferred from code | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/profile/password.php`, `MVC/models/User.php` | `tests/Feature/ProfileTest.php` (testChangePassword) | Implemented |
| FR-10 | Member posts and deletes own review on a menu item (AJAX) | `README.md` (Task 3) | [§6](../02-arc42/06-runtime-view.md) | `MVC/controllers/api/reviews_add.php`, `MVC/controllers/api/reviews_delete.php`, `MVC/models/Review.php`, `MVC/public/js/reviews.js` | `tests/Feature/ReviewsApiTest.php` (testMemberAddsAReview, testDeleteOwnReview, testCannotDeleteOthersReview) | Implemented |
| FR-11 | Member posts and deletes own review on a restaurant (AJAX) | `MVC/database/schema.sql` (Task 3 extension) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/api/restaurant_reviews_add.php`, `MVC/controllers/api/restaurant_reviews_delete.php`, `MVC/models/RestaurantReview.php`, `MVC/public/js/restaurant_reviews.js` | `tests/Feature/ReviewsApiTest.php` | Implemented |
| FR-12 | Member creates, edits and deletes food experience posts | `README.md` (Task 4) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/foodexperience/create.php`, `MVC/controllers/foodexperience/edit.php`, `MVC/controllers/foodexperience/delete.php`, `MVC/models/FoodPost.php`, `MVC/views/foodexperience/form.php` | `tests/Feature/FoodExperienceTest.php` (testMemberPublishesAPost, testEditOwnPost, testDeleteOwnPost, testCannotEditSomeoneElsesPost) | Implemented |
| FR-13 | Member or admin comments on food experience posts, and comments can be deleted | `README.md` (Task 4) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/api/foodexp_comment_add.php`, `MVC/controllers/api/foodexp_comment_delete.php`, `MVC/models/FoodComment.php`, `MVC/public/js/foodexp.js` | `tests/Feature/FoodExperienceTest.php` (testAddComment, testAdminCanComment, testDeleteOwnComment) | Implemented |
| FR-14 | Admin sees the dashboard | `README.md` (Task 2) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/admin/dashboard.php`, `MVC/views/admin/dashboard.php` | `tests/Feature/AdminTest.php` (testDashboardCounts) | Implemented |
| FR-15 | Admin creates, edits and deletes restaurants | `README.md` (Task 2) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/admin/restaurants_list.php`, `MVC/controllers/admin/restaurants_form.php`, `MVC/controllers/admin/restaurants_delete.php`, `MVC/models/Restaurant.php` | `tests/Feature/AdminTest.php` (testCreateRestaurant, testEditRestaurant, testDeleteRestaurantNeedsPostAndToken, testDeleteRestaurantAlsoDeletesItsMenu) | Implemented |
| FR-16 | Admin creates, edits and deletes menu items with an image | `README.md` (Task 2) | [§5](../02-arc42/05-building-block-view.md), [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/controllers/admin/menu_list.php`, `MVC/controllers/admin/menu_form.php`, `MVC/controllers/admin/menu_delete.php`, `MVC/models/MenuItem.php` | `tests/Feature/AdminTest.php` (testCreateMenuItemWithImage, testEditMenuItem, testDeleteMenuItem), `tests/Feature/FileUploadDriverTest.php` (testMenuImageIsSavedInPublicUploads) | Implemented |
| FR-17 | Admin lists members and removes member accounts | `README.md` (Task 4) | [§5](../02-arc42/05-building-block-view.md) | `MVC/controllers/admin/members.php`, `MVC/controllers/admin/members_delete.php`, `MVC/models/User.php` | `tests/Feature/AdminTest.php` (testMembersList, testDeleteMemberRemovesTheirContent, testAdminsCannotBeDeletedFromTheMembersPage) | Implemented |
| FR-18 | Admin removes reviews, restaurant reviews, food experience posts and comments | `README.md` (Task 4, moderation) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/controllers/api/admin_review_delete.php`, `MVC/controllers/api/admin_restaurant_review_delete.php`, `MVC/controllers/api/admin_post_delete.php`, `MVC/controllers/api/admin_comment_delete.php` | `tests/Feature/ReviewsApiTest.php` (testAdminDeletesAnyReview), `tests/Feature/FoodExperienceTest.php` (testAdminDeletesAnyPost, testAdminDeletesAnyComment). No test for admin deletion of restaurant reviews was found. | Implemented |
| FR-19 | Images are JPEG or PNG, up to 2 MB, stored on disk or in MySQL | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md), [ADR-0003](../04-adr/0003-store-sessions-and-uploads-in-mysql.md) | `MVC/config/helpers.php`, `MVC/controllers/media/show.php` | `tests/Feature/FileUploadDriverTest.php`, `tests/Feature/ProfileTest.php` (testProfilePictureUpload, testJpegUpload, testPictureMustBeAnImage, testPictureOver2MbIsRefused) | Implemented |
| FR-20 | Unknown pages and missing records return 404 | Inferred from code | [§5](../02-arc42/05-building-block-view.md) | `MVC/index.php`, `MVC/controllers/restaurants/show.php`, `MVC/controllers/menu/show.php` | `tests/Feature/PublicPagesTest.php` (testUnknownPageIs404, testMissingRestaurantIs404, testMissingMenuItemIs404) | Implemented |

## Non-functional requirements

| ID | Requirement | Source | Design | Implementation | Verification | Status |
|----|-------------|--------|--------|----------------|--------------|--------|
| NFR-01 | Passwords are stored as hashes and checked with `password_verify` | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/models/User.php`, `MVC/controllers/auth/login.php`, `MVC/controllers/auth/register.php` | `tests/Unit/Models/UserTest.php` (testRegisterHashesThePasswordAndDefaultsToMember, testChangePassword) | Implemented |
| NFR-02 | All database access uses PDO prepared statements | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/config/db.php`, `MVC/models/User.php`, `MVC/models/Restaurant.php` | None (no automated test) | Implemented |
| NFR-03 | A CSRF token is checked on every form and AJAX write, and deletes use POST | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/config/session.php`, `MVC/config/helpers.php`, `MVC/public/js/reviews.js` | `tests/Feature/AuthTest.php` (testLoginNeedsCsrfToken), `tests/Feature/ReviewsApiTest.php` (testReviewNeedsCsrf), `tests/Feature/FoodExperienceTest.php` (testCommentNeedsCsrf) | Partial |
| NFR-04 | Session cookies are HttpOnly, SameSite=Lax, and Secure over HTTPS | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/config/session.php`, `MVC/config/helpers.php` | `tests/Feature/AuthTest.php` (testSessionCookieFlags) | Implemented |
| NFR-05 | The session id changes at login | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/controllers/auth/login.php` | None (no automated test) | Implemented |
| NFR-06 | Output is escaped with `e()` | `README.md` (Security) | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/config/helpers.php`, `MVC/views/` | None (no automated test) | Implemented |
| NFR-07 | Sessions and uploads can be kept in MySQL, so the app works on hosts with no lasting disk | `README.md` (Deploying) | [§7](../02-arc42/07-deployment-view.md), [ADR-0003](../04-adr/0003-store-sessions-and-uploads-in-mysql.md) | `MVC/config/session_handler.php`, `MVC/config/helpers.php`, `MVC/database/hosting.sql`, `Dockerfile.vercel` | `tests/Unit/Models/DbSessionHandlerTest.php`, `tests/Feature/AuthTest.php` (testSessionsAreStoredInTheDatabase), `tests/Unit/HelpersTest.php` (testUploadDriverDefaultsToFiles). The feature suite runs with `UPLOAD_DRIVER=db` (`tests/Support/AppServer.php`). | Implemented |
| NFR-08 | The container creates tables and demo data on an empty database and leaves existing data alone | `README.md` (Deploying) | [§7](../02-arc42/07-deployment-view.md), [ADR-0005](../04-adr/0005-idempotent-database-install-on-start.md) | `deploy/start.sh`, `MVC/database/install.php`, `MVC/database/Installer.php` | `tests/Unit/InstallerTest.php` (testInstallOnAnExistingDatabaseChangesNothing, testFreshInstallCreatesEveryTableAndSeed), `tests/Feature/ProductionServerTest.php` | Implemented |
| NFR-09 | If the database cannot be reached, visitors see a 503 page after about 10 seconds | Inferred from code | [§8](../02-arc42/08-crosscutting-concepts.md), [§10](../02-arc42/10-quality-requirements.md) | `MVC/config/db.php` | None (no automated test) | Implemented |
| NFR-10 | The production image does not serve source or config files, and sends security headers | `README.md` (Security), `deploy/apache.conf` | [§7](../02-arc42/07-deployment-view.md), [§8](../02-arc42/08-crosscutting-concepts.md) | `deploy/apache.conf`, `deploy/php.ini`, `Dockerfile.vercel` | `tests/Feature/ProductionServerTest.php` (testSourceFilesAreNotServed, testSecurityHeaders, testNoDirectoryListings) | Implemented |
| NFR-11 | PHP and MySQL use the same configured time zone | Inferred from code | [§8](../02-arc42/08-crosscutting-concepts.md) | `MVC/config/db.php`, `Dockerfile.vercel` | `tests/Unit/DbConfigTest.php` (testAppTimezoneSetsPhpAndMysqlTime) | Implemented |
| NFR-12 | Input is limited in length and form: names up to 100 characters, emails up to 150, passwords at least 8, post titles up to 200, review comments 1 to 500 | Inferred from code | [§8](../02-arc42/08-crosscutting-concepts.md#input-validation) | `MVC/controllers/auth/register.php`, `MVC/controllers/profile/update.php`, `MVC/controllers/foodexperience/create.php`, `MVC/controllers/api/reviews_add.php` | `tests/Feature/AuthTest.php` (testRegisterValidation), `tests/Feature/FoodExperienceTest.php` (testCreateValidation, testCommentValidation). No test for the review length rule was found. | Implemented |
| NFR-13 | The first install sets the admin password from `ADMIN_PASSWORD`, and an existing database keeps its admin password | `README.md` (Deploying) | [§7](../02-arc42/07-deployment-view.md#environment-variables), [ADR-0005](../04-adr/0005-idempotent-database-install-on-start.md) | `MVC/database/install.php`, `MVC/database/Installer.php` | `tests/Unit/InstallerTest.php` (testFreshSeedGetsThePrivateAdminPassword, testAdminPasswordIsLeftAloneOnAnExistingDatabase, testAdminPasswordCanBeForcedOnAnExistingDatabase) | Implemented |

## Coverage summary

| Measure | Count |
|---------|-------|
| Requirements | 33 (20 FR, 13 NFR) |
| With an automated test | 29 |
| Without an automated test | 4 (NFR-02, NFR-05, NFR-06, NFR-09) |
| Implemented / Partial / Not implemented / Unverified / Removed | 32 / 1 / 0 / 0 / 0 |

## Gaps

Requirements without automated tests:

- NFR-02 Prepared statements. Checked by reading the models only.
- NFR-05 Session id change at login. No test name mentions it.
- NFR-06 Output escaping. Checked by reading the helper, not each view.
- NFR-09 503 page when the database is down. Only the code and its comment.

Partial requirements:

- **G-1 (NFR-03):** `MVC/controllers/auth/logout.php` works on GET and has no CSRF check ([R-01](../02-arc42/11-risks-and-technical-debt.md)).
- **G-2 (NFR-03):** The AJAX delete controllers under `MVC/controllers/api/` do not check the HTTP method. The README says deletes accept only POST or DELETE ([R-02](../02-arc42/11-risks-and-technical-debt.md)).

Documented but missing from the code:

- `README.md` Option A runs `docker compose`. No `docker-compose.yml` file is in the repository ([R-05](../02-arc42/11-risks-and-technical-debt.md)).

Verification not confirmed:

- Admin deletion of restaurant reviews (FR-18) has no test found by name. The route exists in `MVC/index.php`.

## Changes in this version

- NFR-07 was `Partial` in the 2026-12-05 matrix, because the database upload driver was thought to
  have no test. The feature suite runs with `UPLOAD_DRIVER=db`, so the status is `Implemented`.
- New IDs added: NFR-12 (input limits, found in the controllers) and NFR-13 (admin password from
  `ADMIN_PASSWORD`, documented in the README deploy steps). No IDs were renumbered or reused.
