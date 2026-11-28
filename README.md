# Foodly - Online Food Blog

A PHP MVC web application built for **Web Technologies Project 07**.
Visitors browse restaurants and food items, members post reviews and food
experiences, and admins manage all content.

**Live site:** <https://online-food-blog.vercel.app>
(Vercel container runtime + TiDB Cloud Starter MySQL, both free tiers.
The demo member accounts below work there; the live admin has a private password.)

## Architecture / How it Works

```mermaid
flowchart TD
    Router --> Controllers
    Controllers --> Models
    Controllers --> Views
    Controllers --> Config
    Models --> Config
    Config --> Database
    Views --> Public
```


## Tech stack
- PHP 8 (no framework, hand-rolled MVC)
- MySQL 5.7+ / MariaDB
- Vanilla JavaScript (no jQuery, no build step)
- Single CSS file with a custom "warm food vibes" theme

## Folder layout
```
MVC/
  index.php             front controller / router
  .htaccess             Apache URL rewrite
  config/               db.php, session.php, helpers.php
  models/               one PHP class per table
  controllers/
    auth/               register, login, logout
    profile/            show / update / change password
    home/               visitor home
    restaurants/        public browse + single page
    menu/               menu item detail
    admin/              admin CRUD + moderation
    foodexperience/     food experience posts
    api/                AJAX endpoints (return JSON)
  views/                PHP view templates
  public/
    css/style.css       theme
    js/                 main.js, search.js, reviews.js, foodexp.js, admin_inline.js
    uploads/menu/       menu item images
    uploads/profiles/   profile pictures
  database/
    schema.sql          shared schema (do not modify)
    seed.sql            sample data
```

## Setup

### Option A - Docker (easiest, recommended)
Make sure Docker Desktop is running, then:
```bash
docker compose up -d --build
```
Open <http://localhost:8080/>. That's it - MySQL is started, schema +
seed are loaded automatically.

To stop:
```bash
docker compose down
```
To start fresh (wipes DB volume):
```bash
docker compose down -v && docker compose up -d --build
```

### Option B - Local PHP + MySQL

#### 1. Create the database
```bash
mysql -u root -p < MVC/database/schema.sql
mysql -u root -p < MVC/database/seed.sql
```

#### 2. Configure DB credentials
The defaults are `root` / empty password on `127.0.0.1:3306`, database
`online_food_blog`. Change them with environment variables instead of editing
code: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (plus `DB_SSL=true`
for cloud databases). `DATABASE_URL=mysql://user:pass@host:port/db` works too.

#### 3. Run the app
**PHP built-in server**:
```bash
cd MVC
php -S localhost:8000
```
Open <http://localhost:8000/>.

**Apache (XAMPP/MAMP)**: point DocumentRoot to the `MVC/` folder so
`.htaccess` is honored.

## Default seeded accounts

| Role   | Email                | Password   |
|--------|----------------------|------------|
| admin  | admin@foodly.com     | admin123 (local only; the live site uses a private password) |
| member | sara@foodly.com      | member123  |
| member | tariq@foodly.com     | member123  |

## Deploying (Vercel + TiDB Cloud)

The live site runs the PHP + Apache image from `Dockerfile.vercel` on
Vercel's container runtime. Serverless instances have no lasting disk, so the
image sets `SESSION_DRIVER=db` and `UPLOAD_DRIVER=db`: sessions and uploaded
images are stored in MySQL (`app_sessions`, `app_uploads`, created by
`MVC/database/hosting.sql`; `schema.sql` is unchanged).

On every start the container runs `MVC/database/install.php --seed`, which
creates missing tables and loads the demo data into an empty database. Existing
data is left alone; the one exception is old demo photo links that broke or
showed the wrong dish, which are swapped for working ones (only where the row
still has that exact old link, so photos an admin chose are kept).

1. Create a free **TiDB Cloud Starter** cluster (MySQL compatible) at
   <https://tidbcloud.com>, in the same region as the Vercel function
   (`vercel.json` uses `sin1`, Singapore).
2. Set the project's environment variables on Vercel: `DB_HOST`, `DB_PORT`,
   `DB_USER`, `DB_PASS`, `DB_NAME=online_food_blog`, `DB_SSL=true`, and
   `ADMIN_PASSWORD` (replaces the public demo admin password on first install).
3. Set the framework preset to Container once: `vercel project update --framework container`.
4. Deploy: `vercel deploy --prod`.

The same image runs anywhere Docker does (Render, Railway, a VPS):
`docker build -f Dockerfile.vercel -t foodly . && docker run -p 8080:80 -e DB_HOST=... foodly`.

## Running the tests

PHPUnit tests cover every model method, the helpers, and every page and API
route over real HTTP (as a guest, member and admin), including uploads, CSRF
and permission checks.

```bash
# a throwaway MySQL for the tests (port 3399, wiped on every run)
docker run -d --name foodly-test-mysql -e MYSQL_ROOT_PASSWORD=testroot -p 127.0.0.1:3399:3306 mysql:8.4

composer install
composer test                 # unit + feature tests (starts php -S by itself)
composer test:unit            # only the unit tests
```

- `APP_URL=http://127.0.0.1:8080 vendor/bin/phpunit --testsuite feature` runs the
  feature tests against an already running server, e.g. the Docker image.
- `LIVE_URL=https://online-food-blog.vercel.app LIVE_ADMIN_PASSWORD=... vendor/bin/phpunit --testsuite live`
  checks the deployed site end to end and removes everything it creates.
- GitHub Actions (`.github/workflows/tests.yml`) runs the suite on every push,
  both on `php -S` and against the production Docker image.

## Feature map (PDF tasks)

| Task | Student ID    | What it covers                                                                |
|------|---------------|-------------------------------------------------------------------------------|
| 1    | 23-52978-3    | Auth, register, login, Remember Me, profile, visitor home, basic browse       |
| 2    | 23-52980-3    | Admin dashboard, restaurant + menu CRUD with image upload                     |
| 3    | 23-53027-3    | AJAX search/filter, member reviews on food items (post / delete via AJAX)     |
| 4    | 24-56637-1    | Food Experience posts + comments, admin moderation (remove members/reviews/posts/comments) |

## Security
- Passwords hashed with `password_hash` (bcrypt), verified with `password_verify`
- All DB queries use PDO **prepared statements**
- Output escaped via `e()` (`htmlspecialchars`)
- Image uploads validated server-side for MIME type and ≤2MB
- Session check on all auth-gated pages
- Admin gate on `/admin/*` routes
- Member-only gate on review posting and food experience creation
- CSRF token on every form and AJAX call; deletes only accept POST (or DELETE via AJAX)
- New session id at login; session and remember-me cookies are HttpOnly,
  SameSite=Lax, and Secure over https
- The Docker image only serves files under `public/` directly; config, models
  and SQL files are never reachable from the browser
