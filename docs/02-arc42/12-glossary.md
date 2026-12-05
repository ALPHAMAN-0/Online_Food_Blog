# 12. Glossary

Purpose: define the terms used in the code and in these docs.

| Term | Meaning in this repository |
|------|----------------------------|
| ADR | Architecture Decision Record. A short file that records one decision and its reasons. See the [ADR folder](../04-adr/README.md). |
| Advisory lock | A MySQL named lock (`GET_LOCK('foodly_install')`) so that only one install runs at a time. |
| AJAX endpoint | A route in the `api/` group that returns JSON. The pages call it with `fetch`. |
| `app_sessions` | Hosting table that stores PHP sessions when `SESSION_DRIVER=db`. |
| `app_uploads` | Hosting table that stores uploaded images when `UPLOAD_DRIVER=db`. |
| arc42 | The architecture documentation template these docs follow. |
| Container runtime | Vercel's way of running the image built from `Dockerfile.vercel`. |
| Controller | A PHP file in `MVC/controllers/` that handles one page or one endpoint. |
| CRUD | Create, read, update and delete. Used for restaurants and menu items in the admin area. |
| CSRF token | A random value kept in the session and sent with each form or AJAX write. The server checks it. |
| Food experience | A post by a member about a restaurant, a food item or both, with comments. |
| Front controller | `MVC/index.php`. Every request enters here. |
| Hosting tables | The tables in `MVC/database/hosting.sql`, added for cloud hosting. |
| Idempotent install | Running the install again changes nothing that already exists. |
| Member | A registered user with role `member`. |
| Menu item | A food item that belongs to a restaurant. Table `menu_items`. |
| Model | A PHP class in `MVC/models/` that reads and writes one table with PDO. |
| MADR | Markdown Architectural Decision Records, the format of the ADRs here. |
| PDO | PHP Data Objects, the database access layer, used with prepared statements. |
| Remember Me | A 30-day cookie that logs a user back in. Only its hash is stored. |
| RTM | Requirements traceability matrix. See the [traceability matrix](../05-rtm/README.md). |
| Restaurant review | A member comment on a restaurant. Table `restaurant_reviews`. |
| Review | A member comment on a menu item. Table `reviews`. |
| Seed | Demo data from `MVC/database/seed.sql`. |
| Serverless instance | A short-lived copy of the app. Its disk does not last between requests. |
| TiDB Cloud | A hosted MySQL-compatible database, used for the live site. |
| View | A PHP template in `MVC/views/` that renders HTML. |
