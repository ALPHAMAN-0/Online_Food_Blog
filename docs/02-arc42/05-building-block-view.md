# 5. Building block view

Purpose: show how the code is split into blocks, and which path holds each one.

## Level 1: main blocks

The system has three containers: the Browser UI, the Web App and the Database. They are drawn in
[C4 Level 2](../03-c4-model/02-container.md). Inside the Web App, the blocks are these.

| Block | Responsibility | Source path |
|-------|----------------|-------------|
| Front controller | Reads the route, sets the exception handler, dispatches to one controller | `MVC/index.php` |
| Config | DB settings from environment variables, PDO connection, session start, auth and CSRF helpers, URL, escaping and upload helpers | `MVC/config/` |
| Controllers | Handle one page or one AJAX endpoint: check access, validate input, call models, render a view or return JSON | `MVC/controllers/` |
| Models | One PHP class per table, with PDO prepared statements | `MVC/models/` |
| Views | PHP templates for pages, with a shared header and footer | `MVC/views/` |
| Public assets | CSS, JavaScript and upload folders served as files | `MVC/public/` |
| Database setup | Creates tables from SQL files and optionally loads demo data | `MVC/database/` |
| Container files | Image build, Apache site, PHP settings, start script | `Dockerfile.vercel`, `deploy/` |
| Tests | Unit, feature and live PHPUnit suites | `tests/` |

Component detail: [C4 Level 3](../03-c4-model/03-component.md).

## Level 2: controllers

| Area | Files | Routes served |
|------|-------|---------------|
| Home | `MVC/controllers/home/index.php` | `/` and `home` |
| Auth | `MVC/controllers/auth/register.php`, `login.php`, `logout.php` | `register`, `login`, `logout` |
| Profile | `MVC/controllers/profile/show.php`, `update.php`, `password.php` | `profile`, `profile/update`, `profile/password` |
| Restaurants | `MVC/controllers/restaurants/index.php`, `show.php` | `restaurants`, `restaurants/{id}` |
| Menu | `MVC/controllers/menu/show.php` | `menu/{id}` |
| Media | `MVC/controllers/media/show.php` | `media/{id}`, images stored in `app_uploads` |
| Admin | `MVC/controllers/admin/` (9 files) | `admin/...`, `admin/restaurants/...`, `admin/menu/...`, `admin/members/...` |
| Food experience | `MVC/controllers/foodexperience/` (5 files) | `food-experience/...` |
| API | `MVC/controllers/api/` (11 files) | `api/search`, `api/reviews/...`, `api/restaurant-reviews/...`, `api/food-exp/comments/...`, `api/admin/...` |

`MVC/index.php` has 38 route branches. Routes with an id are matched with regular expressions, and
the id is passed through `$_GET['id']`.

## Level 2: models

| Model | Table | Main methods |
|-------|-------|--------------|
| `MVC/models/User.php` | `users` | `register`, `find_by_email`, `find_by_id`, `update_profile`, `change_password`, `set_remember_token`, `clear_remember_token`, `list_members`, `delete_user` |
| `MVC/models/Restaurant.php` | `restaurants` | `create`, `update`, `delete`, `find`, `all`, `search`, `count_all` |
| `MVC/models/MenuItem.php` | `menu_items` | `create`, `update`, `delete`, `find`, `find_with_restaurant`, `by_restaurant`, `search`, `count_all` |
| `MVC/models/Review.php` | `reviews` | `create`, `delete`, `find`, `by_menu_item`, `owned_by`, `count_all` |
| `MVC/models/RestaurantReview.php` | `restaurant_reviews` | `create`, `delete`, `find`, `by_restaurant`, `owned_by`, `count_all` |
| `MVC/models/FoodPost.php` | `food_experience_posts` | `create`, `update`, `delete`, `find`, `find_with_author`, `all_with_author`, `owned_by`, `count_all` |
| `MVC/models/FoodComment.php` | `food_experience_comments` | `create`, `delete`, `find`, `by_post`, `owned_by` |

## Level 2: config, database and public files

| Path | Role |
|------|------|
| `MVC/config/db.php` | Reads DB settings from environment variables, opens the PDO connection, sets the time zone |
| `MVC/config/session.php` | Starts the session, remember-me login, `is_admin` and `is_member` checks, `require_login` and related guards, CSRF helpers |
| `MVC/config/session_handler.php` | `DbSessionHandler`: stores sessions in the `app_sessions` table |
| `MVC/config/helpers.php` | `url`, `asset`, `e`, `flash`, `redirect`, `json_response`, `require_post`, `upload_image` |
| `MVC/database/install.php` | Command-line entry point that creates the tables and optionally seeds them |
| `MVC/database/Installer.php` | Splits SQL files and runs them under the `foodly_install` lock |
| `MVC/database/schema.sql` | Shared schema for the seven app tables |
| `MVC/database/hosting.sql` | Hosting tables `app_sessions` and `app_uploads` |
| `MVC/database/seed.sql` | Demo data |
| `MVC/public/js/` | `main.js`, `search.js`, `reviews.js`, `restaurant_reviews.js`, `foodexp.js`, `admin_inline.js` |
| `MVC/public/css/style.css` | The one stylesheet |
| `MVC/public/uploads/` | Folders `menu` and `profiles`, used when `UPLOAD_DRIVER` is not `db` |

## Important interfaces between blocks

- The front controller calls one controller file per route. The controller returns HTML or JSON.
- Controllers call models. Models get the shared `$pdo` from `MVC/config/db.php`.
- The start script calls `MVC/database/install.php` with `--seed` before Apache starts.

**Evidence:** `MVC/index.php`, `MVC/config/*.php`, `MVC/controllers/**/*.php`, `MVC/models/*.php`,
`MVC/database/*`, `MVC/public/js/`, `deploy/start.sh`
