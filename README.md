# Foodly – Online Food Blog

[![tests](https://github.com/ALPHAMAN-0/Online_Food_Blog/actions/workflows/tests.yml/badge.svg)](https://github.com/ALPHAMAN-0/Online_Food_Blog/actions/workflows/tests.yml)

A restaurant and food blog written in plain PHP (hand-made MVC, no framework),
built for **Web Technologies Project 07**.

- **Visitors** browse restaurants, menus and food stories, and search them live.
- **Members** review dishes and restaurants and share their own food experiences.
- **Admins** manage restaurants, menus and members, and moderate everything.

**Live site:** <https://online-food-blog.vercel.app>
(Vercel container hosting + TiDB Cloud MySQL, both on free plans.)

---

## Contents

1. [Who can do what](#1-who-can-do-what)
2. [The big picture](#2-the-big-picture)
3. [How a request works (MVC)](#3-how-a-request-works-mvc)
4. [Live search and reviews (AJAX)](#4-live-search-and-reviews-ajax)
5. [Login, sessions and Remember Me](#5-login-sessions-and-remember-me)
6. [Database](#6-database)
7. [Folder layout](#7-folder-layout)
8. [Run it on your computer](#8-run-it-on-your-computer)
9. [Configuration](#9-configuration)
10. [Pages and API](#10-pages-and-api)
11. [Tests](#11-tests)
12. [Deploying](#12-deploying)
13. [Working on the code (branches and pull requests)](#13-working-on-the-code)
14. [Security](#14-security)
15. [Team and tasks](#15-team-and-tasks)

---

## 1. Who can do what

There are three kinds of users. A visitor is anyone who is not logged in.

| What                                                         | Visitor | Member | Admin |
|--------------------------------------------------------------|:-------:|:------:|:-----:|
| Browse restaurants, menus and food experience posts          | ✅ | ✅ | ✅ |
| Live search by name, location and area                       | ✅ | ✅ | ✅ |
| Register and log in (with "Remember Me")                     | ✅ |    |    |
| Edit profile, profile photo and password                     |    | ✅ | ✅ |
| Review dishes and restaurants                                |    | ✅ |    |
| Write food experience posts and comment on posts             |    | ✅ | ✅ |
| Edit or delete **their own** posts, reviews and comments     |    | ✅ | ✅ |
| Add, edit and delete restaurants and menu items (with photo) |    |    | ✅ |
| Remove members, and delete **any** review, post or comment   |    |    | ✅ |

## 2. The big picture

```mermaid
flowchart LR
    browser["Web browser<br/>(visitor, member or admin)"]

    subgraph vercel["Vercel (region sin1, Singapore)"]
        cdn["Vercel edge<br/>HTTPS + bot protection"]
        app["Docker container<br/>Apache + PHP 8.5<br/>built from Dockerfile.vercel"]
    end

    db[("TiDB Cloud Starter<br/>MySQL-compatible database")]
    photos["Unsplash<br/>demo food photos"]

    browser -->|"pages, forms, AJAX"| cdn --> app
    app -->|"PDO over TLS"| db
    browser -.->|"loads demo photos"| photos
```

- Everything the site shows comes from **one PHP app** in the `MVC/` folder.
- The app stores **everything in MySQL**: users, restaurants, reviews, and on
  Vercel also the login sessions and uploaded images (the containers have no
  lasting disk).
- The demo dishes use photos hosted by Unsplash. Photos that admins upload are
  stored in the database and served by the app at `/media/{id}`.

## 3. How a request works (MVC)

MVC means the code is split into three jobs:

- **Model** – talks to the database (`MVC/models/`, one class per table).
- **View** – builds the HTML (`MVC/views/`).
- **Controller** – handles one page or action: checks who you are, reads the
  form, calls models, then picks a view (`MVC/controllers/`).

Every URL goes through a single file, the **front controller** `MVC/index.php`,
which decides which controller runs.

```mermaid
flowchart TD
    req["Browser asks for a URL<br/>e.g. GET /restaurants/1"] --> rw{"Apache rewrite rule<br/>(.htaccess, deploy/apache.conf)"}
    rw -->|"an existing file under public/"| static["CSS, JS and images<br/>are sent directly"]
    rw -->|"anything else"| fc["MVC/index.php<br/>(front controller)"]
    fc --> boot["1. config/helpers.php<br/>2. config/db.php (connect to MySQL)<br/>3. config/session.php (who is logged in)"]
    boot --> router{"Which route?<br/>(if / elseif list)"}
    router -->|"page"| ctrl["controllers/AREA/NAME.php"]
    router -->|"api/..."| api["controllers/api/NAME.php"]
    router -->|"no match"| nf["404 page"]
    ctrl --> models["models/*.php<br/>(prepared SQL statements)"]
    api --> models
    models <--> db[("MySQL")]
    ctrl --> views["views/layouts/header.php<br/>+ views/AREA/NAME.php<br/>+ views/layouts/footer.php"]
    views --> html["HTML page"]
    api --> json["JSON answer"]
```

The same flow as a timeline, for opening a restaurant page:

```mermaid
sequenceDiagram
    autonumber
    actor U as Browser
    participant A as Apache
    participant F as index.php
    participant C as controllers/restaurants/show.php
    participant M as Models
    participant D as MySQL
    participant V as views/restaurants/show.php

    U->>A: GET /restaurants/1
    A->>F: index.php?route=restaurants/1
    F->>F: load helpers, connect DB, start session
    F->>C: route matches "restaurants/(number)", id = 1
    C->>M: Restaurant find(1), MenuItem by_restaurant(1), RestaurantReview by_restaurant(1)
    M->>D: SELECT ... WHERE id = ? (prepared)
    D-->>M: rows
    M-->>C: arrays
    C->>V: render header + page + footer
    V-->>U: HTML (menu cards, reviews, photo)
```

## 4. Live search and reviews (AJAX)

Some actions happen **without reloading the page**. JavaScript in
`MVC/public/js/` calls small JSON endpoints in `MVC/controllers/api/`.

| JavaScript file          | What it does                                                  |
|--------------------------|---------------------------------------------------------------|
| `search.js`              | Live search on the home and restaurants pages                 |
| `reviews.js`             | Add and delete reviews of a dish                              |
| `restaurant_reviews.js`  | Add and delete reviews of a restaurant                        |
| `foodexp.js`             | Add and delete comments on food experience posts              |
| `admin_inline.js`        | Admin "delete" buttons on posts                               |
| `main.js`                | Checks forms in the browser before they are sent              |

Example: a member adds a review to a dish.

```mermaid
sequenceDiagram
    autonumber
    actor U as Member
    participant JS as reviews.js
    participant API as controllers/api/reviews_add.php
    participant DB as MySQL

    U->>JS: types a review, clicks "Post"
    JS->>API: POST /api/reviews/add (text + CSRF token)
    API->>API: CSRF token correct? logged in as a member?<br/>dish exists? text 1-500 characters?
    alt everything OK
        API->>DB: INSERT INTO reviews (prepared)
        API-->>JS: {"ok": true, ...}
        JS-->>U: new review appears at once
    else a check fails
        API-->>JS: {"ok": false, "error": "..."} with 400 / 401 / 403 / 404
        JS-->>U: shows the error message
    end
```

Deleting works the same way: the script sends `DELETE /api/reviews/{id}`
with the CSRF token in an `X-CSRF-Token` header, and the server checks that
the review belongs to you (or that you are an admin, on the `/api/admin/...`
endpoints).

## 5. Login, sessions and Remember Me

```mermaid
flowchart TD
    form["POST /login<br/>email + password + CSRF token"] --> csrf{"CSRF token correct?"}
    csrf -->|"no"| deny["403, form rejected"]
    csrf -->|"yes"| check{"User found and<br/>password_verify() OK?"}
    check -->|"no"| err["Show 'Invalid email or password.'"]
    check -->|"yes"| regen["New session id<br/>(stops session fixation)"]
    regen --> sess["Save user id, name, role in the session"]
    sess --> rem{"'Remember Me' ticked?"}
    rem -->|"yes"| token["Make a random token.<br/>Store only its SHA-256 hash in users.remember_token.<br/>Cookie lasts 30 days (HttpOnly, SameSite=Lax, Secure on https)"]
    rem -->|"no"| go
    token --> go{"Role?"}
    go -->|"admin"| dash["/admin/dashboard"]
    go -->|"member"| home["/ (home)"]

    later["A later visit with no session<br/>but with the remember_token cookie"] --> hash["Hash the cookie value and look it up"]
    hash -->|"found"| relog["Logged in again automatically<br/>(new session id)"]
```

- **Logout** deletes the token from the database, removes the cookie and ends
  the session.
- **Where sessions live:** normally in PHP's session files. On Vercel
  (`SESSION_DRIVER=db`) they are stored in the `app_sessions` table, so a login
  keeps working when the next request reaches a different container.

## 6. Database

Seven tables come from the shared `MVC/database/schema.sql` (do not change it).
Two extra tables for cloud hosting come from `MVC/database/hosting.sql`.

```mermaid
erDiagram
    users ||--o{ reviews : "writes"
    users ||--o{ restaurant_reviews : "writes"
    users ||--o{ food_experience_posts : "writes"
    users ||--o{ food_experience_comments : "writes"
    restaurants ||--o{ menu_items : "has"
    restaurants ||--o{ restaurant_reviews : "gets"
    menu_items ||--o{ reviews : "gets"
    food_experience_posts ||--o{ food_experience_comments : "gets"
    restaurants |o--o{ food_experience_posts : "may be about"
    menu_items |o--o{ food_experience_posts : "may be about"

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash "bcrypt"
        enum role "admin or member"
        varchar profile_picture
        varchar remember_token "SHA-256 hash"
        timestamp created_at
    }
    restaurants {
        int id PK
        varchar name
        varchar location "city"
        varchar area
        text short_background
        text goals
        timestamp created_at
    }
    menu_items {
        int id PK
        int restaurant_id FK
        varchar name
        text description
        decimal price "greater than 0"
        varchar image_path "Unsplash URL, uploads path or /media/id"
        timestamp created_at
    }
    reviews {
        int id PK
        int menu_item_id FK
        int user_id FK
        text comment
        timestamp created_at
    }
    restaurant_reviews {
        int id PK
        int restaurant_id FK
        int user_id FK
        text comment
        timestamp created_at
    }
    food_experience_posts {
        int id PK
        int user_id FK
        varchar title
        text content
        enum post_type "restaurant, food or both"
        int restaurant_id FK "optional"
        int menu_item_id FK "optional"
        timestamp created_at
        timestamp updated_at
    }
    food_experience_comments {
        int id PK
        int post_id FK
        int user_id FK
        text comment
        timestamp created_at
    }
    app_sessions {
        varchar id PK
        mediumblob data
        int last_activity
    }
    app_uploads {
        int id PK
        varchar folder "menu or profiles"
        varchar mime "image/jpeg or image/png"
        mediumblob data
        timestamp created_at
    }
```

**What happens on delete** (handled by the database's foreign keys):

- Delete a **restaurant** → its menu items, their reviews and its restaurant
  reviews are deleted too. Food posts about it stay, but lose the link.
- Delete a **member** → everything they wrote is deleted.
- Delete a **post** → its comments are deleted.

**Restaurant card photos:** restaurants have no photo column, so each
restaurant card shows the newest photo from its menu (the same photo used at
the top of the restaurant page). A restaurant with no menu photos shows its
first letter instead.

## 7. Folder layout

```
Online_Food_Blog/
├── MVC/                         the app (web root)
│   ├── index.php                front controller: every request starts here
│   ├── .htaccess                Apache: send every URL to index.php
│   ├── config/
│   │   ├── helpers.php          url(), e(), flash messages, image uploads, require_post()
│   │   ├── db.php               reads the DB_* settings and opens the PDO connection
│   │   ├── session.php          sessions, Remember Me, login and role checks, CSRF
│   │   └── session_handler.php  keeps sessions in MySQL (SESSION_DRIVER=db)
│   ├── controllers/             one file per page or action
│   │   ├── home/  restaurants/  menu/  foodexperience/  profile/  auth/
│   │   ├── admin/               admin pages (restaurants, menus, members)
│   │   ├── api/                 JSON endpoints used by the JavaScript
│   │   └── media/               sends images that are stored in MySQL
│   ├── models/                  User, Restaurant, MenuItem, Review,
│   │                            RestaurantReview, FoodPost, FoodComment
│   ├── views/                   HTML templates: layouts/ + one folder per area
│   ├── public/                  the only folder the browser reads directly
│   │   ├── css/style.css        the whole theme
│   │   ├── js/                  search, reviews, restaurant_reviews, foodexp, admin_inline, main
│   │   ├── images/
│   │   └── uploads/             menu/ and profiles/ (when UPLOAD_DRIVER=fs)
│   └── database/
│       ├── schema.sql           shared schema (do not modify)
│       ├── seed.sql             demo data
│       ├── hosting.sql          extra tables for cloud hosting
│       ├── Installer.php        creates tables, loads demo data
│       └── install.php          command line: php MVC/database/install.php --seed
├── tests/                       PHPUnit tests: Unit/, Feature/, Live/, Support/
├── deploy/                      apache.conf, php.ini and start.sh for the Docker image
├── Dockerfile.vercel            production image (Apache + PHP 8.5)
├── vercel.json                  Vercel settings (region sin1)
├── .github/workflows/tests.yml  runs the tests on every push
├── composer.json, phpunit.xml   test tools
└── ARCHITECTURE.md, CLAUDE.md   notes for developers
```

## 8. Run it on your computer

You need either **PHP 8.2+ and MySQL 8** (Option A) or **Docker** (Option B).

### Option A – PHP and MySQL

```bash
# 1. create the tables and load the demo data
php MVC/database/install.php --seed

# 2. start PHP's built-in web server
cd MVC
php -S localhost:8000
```

Open <http://localhost:8000/>.

- The default database login is `root` with no password on `127.0.0.1:3306`.
  If yours is different, set it first, for example
  `export DB_USER=me DB_PASS=secret` (see [Configuration](#9-configuration)).
- `install.php` creates the database `online_food_blog` if it is missing and
  never overwrites existing data. Running the SQL files by hand also works:
  `mysql -u root -p < MVC/database/schema.sql`, then the same with `seed.sql`.
- With Apache (XAMPP, MAMP), point the DocumentRoot at the `MVC/` folder so
  `.htaccess` is used.

### Option B – Docker (the same image as the live site)

```bash
# 1. a private network and a MySQL server
docker network create foodly-net
docker run -d --name foodly-db --network foodly-net -e MYSQL_ROOT_PASSWORD=devroot mysql:8.4

# 2. wait until MySQL accepts connections (about 10-30 seconds the first time)
until docker exec foodly-db mysql -uroot -pdevroot -h127.0.0.1 -e 'SELECT 1' >/dev/null 2>&1; do sleep 2; done

# 3. build and start the app; it creates the tables and demo data by itself
docker build -f Dockerfile.vercel -t foodly .
docker run -d --name foodly-app --network foodly-net -p 8080:80 -e DB_HOST=foodly-db -e DB_PASS=devroot foodly
```

Open <http://localhost:8080/>.
To remove everything again:
`docker rm -f foodly-app foodly-db && docker network rm foodly-net`.

### Demo accounts

| Role   | Email              | Password  |
|--------|--------------------|-----------|
| admin  | admin@foodly.com   | `admin123` – **only on your own computer**. The live site uses a private password (`ADMIN_PASSWORD`). |
| member | sara@foodly.com    | `member123` (also works on the live site) |
| member | tariq@foodly.com   | `member123` (also works on the live site) |

## 9. Configuration

All settings come from **environment variables**, so no password is ever
written in the code.

| Variable | Default | What it is for |
|---|---|---|
| `DB_HOST` | `127.0.0.1` | Database server. Also read as `TIDB_HOST`. |
| `DB_PORT` | `3306` | Database port. Also `TIDB_PORT`. |
| `DB_NAME` | `online_food_blog` | Database name. Also `DB_DATABASE`, `TIDB_DATABASE`. |
| `DB_USER` | `root` | Database user. Also `DB_USERNAME`, `TIDB_USER`. |
| `DB_PASS` | *(empty)* | Database password. Also `DB_PASSWORD`, `TIDB_PASSWORD`. |
| `DB_SSL` | on for `*.tidbcloud.com`, otherwise off | Use an encrypted (TLS) connection. |
| `DB_SSL_CA` | system certificates | Path to a CA file for TLS. |
| `DATABASE_URL` | – | All of the above in one line: `mysql://user:pass@host:port/dbname`. Wins over the others. |
| `APP_TIMEZONE` | server time | e.g. `Asia/Dhaka`, so PHP and MySQL agree on dates. |
| `SESSION_DRIVER` | files | `db` keeps sessions in the `app_sessions` table. |
| `UPLOAD_DRIVER` | `fs` (folder `public/uploads/`) | `db` keeps uploaded images in `app_uploads`, shown at `/media/{id}`. |
| `ADMIN_PASSWORD` | – | When the demo data is first loaded, the admin gets this password instead of `admin123`. |
| `AUTO_INSTALL` | `1` | Docker image only: `0` skips the table setup when the container starts. |

The Docker image already sets `SESSION_DRIVER=db`, `UPLOAD_DRIVER=db` and
`APP_TIMEZONE=Asia/Dhaka`.

## 10. Pages and API

All routes are listed in `MVC/index.php`.

### Pages

| URL | What you see | Who |
|---|---|---|
| `/` | Home: featured dishes, featured restaurants, live search | everyone |
| `/restaurants` | All restaurants, with search by name, location and area | everyone |
| `/restaurants/{id}` | One restaurant: its menu and restaurant reviews | everyone |
| `/menu/{id}` | One dish and its reviews | everyone |
| `/food-experience` | All food experience posts | everyone |
| `/food-experience/{id}` | One post and its comments | everyone |
| `/food-experience/new` | Write a post | members and admins |
| `/food-experience/edit/{id}` | Edit a post | the post's author |
| `/food-experience/delete/{id}` | Delete a post (POST) | the post's author |
| `/register`, `/login`, `/logout` | Accounts | everyone |
| `/profile` | Your profile; `/profile/update` and `/profile/password` (POST) save changes | logged in |
| `/media/{id}` | An image stored in the database | everyone |
| `/admin` or `/admin/dashboard` | Numbers at a glance | admin |
| `/admin/restaurants` | List; `/new`, `/edit/{id}`, `/delete/{id}` | admin |
| `/admin/menu/list/{restaurant_id}` | A restaurant's menu; `/admin/menu/new/{restaurant_id}`, `/admin/menu/edit/{id}`, `/admin/menu/delete/{id}` | admin |
| `/admin/members` | Members; `/admin/members/delete/{id}` | admin |

Every delete is a **POST** request with a CSRF token. A plain link can never
delete anything.

### JSON API (used by the JavaScript)

| Method and URL | What it does | Who |
|---|---|---|
| `GET /api/search?q=&location=&area=` | Matching restaurants (with a `cover_image`) and dishes | everyone |
| `POST /api/reviews/add` | Review a dish | members |
| `DELETE /api/reviews/{id}` | Delete your dish review | its author |
| `POST /api/restaurant-reviews/add` | Review a restaurant | members |
| `DELETE /api/restaurant-reviews/{id}` | Delete your restaurant review | its author |
| `POST /api/food-exp/comments/add` | Comment on a post | members and admins |
| `DELETE /api/food-exp/comments/{id}` | Delete your comment | its author |
| `DELETE /api/admin/reviews/{id}` | Remove any dish review | admin |
| `DELETE /api/admin/restaurant-reviews/{id}` | Remove any restaurant review | admin |
| `DELETE /api/admin/posts/{id}` | Remove any post | admin |
| `DELETE /api/admin/comments/{id}` | Remove any comment | admin |

Every answer looks like `{"ok": true, ...}` or `{"ok": false, "error": "..."}`.
Errors use 400 (bad input), 401 (log in first), 403 (not allowed or bad CSRF
token) and 404 (not found).

## 11. Tests

The PHPUnit tests cover every model, the helpers, the installer and every page
and API route over real HTTP, as a visitor, a member and an admin. That
includes uploads, CSRF checks and permissions.

| Suite | Folder | What it checks |
|---|---|---|
| `unit` | `tests/Unit/` | Models, helpers, database settings, installer, sessions |
| `feature` | `tests/Feature/` | Every page and API call through a real web server |
| `live` | `tests/Live/` | The deployed site, end to end (cleans up after itself) |

```bash
# a throwaway MySQL just for the tests (port 3399; wiped on every run)
docker run -d --name foodly-test-mysql -e MYSQL_ROOT_PASSWORD=testroot -p 127.0.0.1:3399:3306 mysql:8.4

composer install
composer test           # unit + feature tests (starts php -S by itself)
composer test:unit      # only the unit tests
```

- `APP_URL=http://127.0.0.1:8080 vendor/bin/phpunit --testsuite feature`
  runs the feature tests against a server that is already running, such as
  the Docker image.
- `LIVE_URL=https://online-food-blog.vercel.app LIVE_ADMIN_PASSWORD=... vendor/bin/phpunit --testsuite live`
  checks the live site.

**GitHub Actions** (`.github/workflows/tests.yml`) runs on every push and pull
request:

```mermaid
flowchart LR
    push["Push or pull request"] --> mysql["Start MySQL 8.4"]
    mysql --> t1["Unit + feature tests<br/>on php -S"]
    t1 --> build["Build the production<br/>Docker image"]
    build --> t2["Feature tests again,<br/>against the image (Apache)"]
    t2 --> logs["Fail on any PHP warning<br/>in the container log"]
```

## 12. Deploying

The live site runs the `Dockerfile.vercel` image on Vercel's container
hosting, with a TiDB Cloud database.

```mermaid
flowchart TD
    copy["Clean copy of the code<br/>(no .git folder)"] -->|"vercel deploy --prod"| build["Vercel builds Dockerfile.vercel<br/>(Apache + PHP 8.5 + pdo_mysql)"]
    build --> start["Container starts: deploy/start.sh"]
    start --> install["php database/install.php --seed"]
    install --> t{"Database empty?"}
    t -->|"yes"| fresh["Create tables, load demo data,<br/>set ADMIN_PASSWORD for the admin"]
    t -->|"no"| keep["Keep all data. Only add missing<br/>hosting tables and replace old broken demo photo links"]
    fresh --> apache["Apache serves the site"]
    keep --> apache
```

**First-time setup**

1. Create a free **TiDB Cloud Starter** cluster at <https://tidbcloud.com>, in
   the same region as the app (`vercel.json` uses `sin1`, Singapore).
2. In the Vercel project, add these environment variables as **sensitive**:
   `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME=online_food_blog`,
   `DB_SSL=true` and `ADMIN_PASSWORD`.
3. Tell Vercel it is a container project (once):
   `vercel project update --framework container`.

**Every deploy**

Deploy from a copy **without the `.git` folder**. Otherwise the Vercel CLI
sends the last commit's author, and Vercel blocks the deploy because that
GitHub address is not a member of the Vercel team.

```bash
rm -rf /tmp/foodly-deploy && mkdir -p /tmp/foodly-deploy/.vercel
git archive HEAD | tar -x -C /tmp/foodly-deploy      # only committed files
cp .vercel/project.json /tmp/foodly-deploy/.vercel/  # which Vercel project to use
cd /tmp/foodly-deploy && vercel deploy --prod
```

The same image runs on any Docker host (Render, Railway, a VPS); see
[Option B](#option-b--docker-the-same-image-as-the-live-site).

## 13. Working on the code

The `main` branch is **protected**: only the repository owner can push to it
or merge into it. Everyone else works like this:

```mermaid
flowchart LR
    b["Create a branch<br/>git switch -c feature/my-change"] --> c["Commit and push<br/>the branch"]
    c --> pr["Open a pull request<br/>into main"]
    pr --> ci["Tests run<br/>automatically"]
    ci --> rev["Owner reviews<br/>and merges"]
```

Rules worth knowing before you change something:

- Do not change `MVC/database/schema.sql`; it is shared. Tables needed only
  for hosting go in `MVC/database/hosting.sql`.
- Deletes must be POST forms that call `require_post()`, never GET links.
- To add a page: add a controller in `MVC/controllers/AREA/`, a view in
  `MVC/views/AREA/`, and a route in `MVC/index.php`.
- To add a JSON endpoint: add a file in `MVC/controllers/api/` and a route in
  `MVC/index.php`; check the CSRF token with `csrf_check()`.

## 14. Security

- Passwords are hashed with `password_hash` (bcrypt) and checked with
  `password_verify`.
- Every database query uses PDO **prepared statements**, so input can never
  change the SQL.
- Everything printed into HTML goes through `e()` (`htmlspecialchars`).
- Every form and AJAX call carries a **CSRF token**. Deletes only accept POST
  (or DELETE from the JavaScript).
- Pages check who you are: login for members' pages, the admin role for
  `/admin/*`, ownership before editing or deleting.
- New session id at login. Session and Remember Me cookies are HttpOnly,
  SameSite=Lax and Secure over https. Only a hash of the Remember Me token is
  stored.
- Uploads: only real JPEG or PNG images (checked on the server), at most 2 MB.
- No secrets in the code: database passwords come from environment variables,
  stored as sensitive values on Vercel.
- On the production server only files under `public/` can be fetched directly.
  Config, models, SQL files and tests are never served. Errors show a short
  message, not a stack trace. Security headers: `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`.

## 15. Team and tasks

| Task | Student ID    | What it covers                                                                |
|------|---------------|-------------------------------------------------------------------------------|
| 1    | 23-52978-3    | Auth, register, login, Remember Me, profile, visitor home, basic browse       |
| 2    | 23-52980-3    | Admin dashboard, restaurant + menu CRUD with image upload                     |
| 3    | 23-53027-3    | AJAX search/filter, member reviews on food items (post / delete via AJAX)     |
| 4    | 24-56637-1    | Food Experience posts + comments, admin moderation (remove members/reviews/posts/comments) |
