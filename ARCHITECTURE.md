---
tags: [architecture, Online_Food_Blog]
---

## 1. Stack
- PHP 8.2+ (production image: PHP 8.5 + Apache), no framework, hand-rolled MVC — composer.json, Dockerfile.vercel
- MySQL 8 / TiDB Cloud (MySQL compatible) — MVC/config/db.php, README.md "Configuration"
- Vanilla JavaScript, no build step — MVC/public/js/
- Single CSS file, custom theme — MVC/public/css/style.css
- PDO prepared statements; passwords via `password_hash`/`password_verify` — README.md "Security"

## 2. Directory map
| path | what lives there |
|---|---|
| MVC/ | app root — front controller + all app code |
| MVC/config | db.php, session.php, helpers.php |
| MVC/controllers | route handlers, grouped: auth, admin, home, restaurants, menu, profile, foodexperience, api |
| MVC/models | one PHP class per table: FoodComment, FoodPost, MenuItem, Restaurant, RestaurantReview, Review, User |
| MVC/views | PHP view templates: admin, auth, foodexperience, home, layouts, menu, profile, restaurants |
| MVC/public | css/style.css, js/*.js, images/, uploads/menu, uploads/profiles |
| MVC/database | schema.sql (shared, do not modify), seed.sql |

## 3. Diagram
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

## 4. Component index
- [[Router]]
- [[Controllers]]
- [[Models]]
- [[Views]]
- [[Config]]
- [[Database]]
- [[Public]]

## 5. Entry points
- Dev (PHP built-in server): `php MVC/database/install.php --seed`, then `cd MVC && php -S localhost:8000` — README.md "Option A"
- Dev (Docker): MySQL container + `docker build -f Dockerfile.vercel -t foodly .`, open http://localhost:8080/ — README.md "Option B" (there is no docker-compose.yml)
- Apache (XAMPP/MAMP): DocumentRoot -> `MVC/` so `.htaccess` is honored — README.md "Option A"
- Prod: Vercel container runtime runs `Dockerfile.vercel`; `deploy/start.sh` runs `MVC/database/install.php --seed` then Apache — README.md "Deploying"
- Front controller (exact path): `MVC/index.php`

## 6. Conventions
- All requests flow through `MVC/index.php`, dispatched on `$_GET['route']` via if/elseif with regex for id-bearing routes — MVC/index.php L8-172
- Route-to-file mapping is literal: e.g. `admin/restaurants/edit/(\d+)` -> `controllers/admin/restaurants_form.php` with `$_GET['id']` set from the match — MVC/index.php L80-83
- Unmatched routes fall through to a 404 branch that renders `views/layouts/header.php` / `footer.php` directly — MVC/index.php L174-180
- `public/...` static asset requests are served by index.php itself (with a manual ext->Content-Type map) when running under `php -S` — MVC/index.php L11-26
- Config bootstrap order in the front controller: helpers.php, then db.php, then session.php — MVC/index.php L4-6

## 7. Where things go
- New public page: add controller file under `MVC/controllers/<area>/`, add matching view under `MVC/views/<area>/`, add a route branch in `MVC/index.php`
- New admin CRUD entity: controller(s) in `MVC/controllers/admin/`, model in `MVC/models/`, views in `MVC/views/admin/`, routes in `MVC/index.php`
- New AJAX/JSON endpoint: controller file in `MVC/controllers/api/`, route branch in `MVC/index.php` (see `api/*` branches)
- New DB table: add to `MVC/database/schema.sql`, add a corresponding model class in `MVC/models/`
- New static asset: place under `MVC/public/css` | `MVC/public/js` | `MVC/public/images`, reference from a view in `MVC/views/`
