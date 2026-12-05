# C4 Level 3: Component, the parts inside the Web App

This diagram zooms into the Web App container. It is for developers. The Browser UI and the
Database have no component diagram of their own (see [02-container.md](02-container.md)).

## Web App

```mermaid
flowchart TB
    visitorUser(["<b>Visitor, Member, Admin</b><br/>[Person]"])
    subgraph webBoundary ["Web App [Container: PHP 8.5 on Apache]"]
        front["<b>Front Controller</b><br/>[Component: MVC/index.php]<br/>Routes each request to one controller"]
        session["<b>Session and Auth Helpers</b><br/>[Component: MVC/config/session.php]<br/>Sessions, remember-me login, role and CSRF checks"]
        sessh["<b>DB Session Handler</b><br/>[Component: MVC/config/session_handler.php]<br/>Stores sessions in app_sessions"]
        dbcfg["<b>Database Connection</b><br/>[Component: MVC/config/db.php]<br/>Reads DB settings and opens a TLS PDO connection"]
        pages["<b>Page Controllers</b><br/>[Component: MVC/controllers/]<br/>Home, auth, profile, restaurants, menu, food experience, media"]
        admin["<b>Admin Controllers</b><br/>[Component: MVC/controllers/admin/]<br/>Dashboard, restaurant and menu CRUD, members"]
        api["<b>API Controllers</b><br/>[Component: MVC/controllers/api/]<br/>JSON endpoints for search, reviews, comments, moderation"]
        models["<b>Models</b><br/>[Component: MVC/models/]<br/>One PHP class per table"]
        views["<b>Views</b><br/>[Component: MVC/views/]<br/>Page templates and shared layout"]
        installer["<b>Installer</b><br/>[Component: MVC/database/Installer.php]<br/>Creates tables and loads seed data once"]
        start["<b>Start Script</b><br/>[Component: deploy/start.sh]<br/>Runs the installer, then starts Apache"]
    end
    db[("<b>Database</b><br/>[Container: MySQL-compatible]")]

    visitorUser -->|"Sends requests using<br/>[HTTPS]"| front
    front -->|"Loads settings through"| dbcfg
    front -->|"Starts the session through"| session
    session -->|"Stores sessions through"| sessh
    front -->|"Dispatches to"| pages
    front -->|"Dispatches to"| admin
    front -->|"Dispatches to"| api
    pages -->|"Reads and writes through"| models
    admin -->|"Reads and writes through"| models
    api -->|"Reads and writes through"| models
    pages -->|"Renders"| views
    admin -->|"Renders"| views
    models -->|"Gets its connection from"| dbcfg
    models -->|"Reads and writes<br/>[SQL over TLS]"| db
    sessh -->|"Reads and writes<br/>[SQL over TLS]"| db
    start -->|"Runs with a 25 second timeout"| installer
    installer -->|"Creates tables and seed data<br/>[SQL over TLS]"| db

    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4component fill:#85bbf0,stroke:#5d82a8,color:#000000
    class visitorUser c4person
    class db c4container
    class front,session,sessh,dbcfg,pages,admin,api,models,views,installer,start c4component
    style webBoundary fill:none,stroke:#444444,stroke-dasharray:5 5
```

### Elements

| Element | Type | Technology | Source path | Responsibility |
|---------|------|------------|-------------|----------------|
| Front Controller | Component | PHP script | `MVC/index.php` | Loads helpers, DB and session; sets the exception handler; routes by `route` (38 branches) |
| Session and Auth Helpers | Component | PHP functions | `MVC/config/session.php` | Session cookie flags, remember-me login, `require_login`, `require_admin`, `require_member`, CSRF token and check |
| DB Session Handler | Component | PHP `SessionHandlerInterface` | `MVC/config/session_handler.php` | Stores PHP sessions in `app_sessions` when `SESSION_DRIVER=db` |
| Database Connection | Component | PHP PDO | `MVC/config/db.php` | Reads `DB_*`, `TIDB_*` and `DATABASE_URL`; TLS; 10 second connect timeout; time zone |
| Helpers | Component | PHP functions | `MVC/config/helpers.php` | `url`, `asset`, `e`, `flash`, `redirect`, `json_response`, `require_post`, `upload_image` |
| Page Controllers | Component | PHP files | `MVC/controllers/` (home, auth, profile, restaurants, menu, foodexperience, media) | Check access, validate input, call models, render a view |
| Admin Controllers | Component | PHP files | `MVC/controllers/admin/` | Admin-only pages for CRUD and member management |
| API Controllers | Component | PHP files | `MVC/controllers/api/` | Return JSON for search, reviews, comments and moderation |
| Models | Component | PHP classes, PDO | `MVC/models/` | `User`, `Restaurant`, `MenuItem`, `Review`, `RestaurantReview`, `FoodPost`, `FoodComment` |
| Views | Component | PHP templates | `MVC/views/` | Pages, forms and the shared header and footer |
| Installer | Component | PHP CLI | `MVC/database/Installer.php`, `MVC/database/install.php` | Runs the SQL files under the `foodly_install` lock; seeds an empty database |
| Start Script | Component | POSIX shell | `deploy/start.sh` | Runs the installer when `AUTO_INSTALL` is 1, then `apache2-foreground` |

### Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| Front Controller | Database Connection | Loads the connection before routing | PHP `require` |
| Front Controller | Session and Auth Helpers | Starts the session on web requests | PHP `require` |
| Session and Auth Helpers | DB Session Handler | Uses it when `SESSION_DRIVER=db` | PHP call |
| Front Controller | Page, Admin, API Controllers | Dispatches on the route | PHP `require` |
| Controllers | Models | Read and write rows | PDO prepared statements |
| Page and Admin Controllers | Views | Render HTML | PHP `require` |
| Models | Database Connection | Get the shared `$pdo` | PHP global |
| DB Session Handler, Models, Installer | Database | Read and write rows | SQL over TLS |
| Start Script | Installer | Runs `install.php --seed` | Shell, 25 second timeout |

The Helpers component is used by every controller and view but is not drawn, to keep the
diagram readable. The Media Controller (`MVC/controllers/media/show.php`) serves uploaded images
from `app_uploads`. It is counted with the Page Controllers.

**Evidence:** `MVC/index.php`, `MVC/config/*.php`, `MVC/controllers/**/*.php`, `MVC/models/*.php`,
`MVC/views/`, `MVC/database/Installer.php`, `MVC/database/install.php`, `deploy/start.sh`
