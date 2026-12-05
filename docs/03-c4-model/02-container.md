# C4 Level 2: Container, the runnable parts of Foodly

This diagram zooms into Foodly. It shows its three containers, the users, and the external
services the browser loads. It is for technical people.

```mermaid
flowchart TB
    visitor(["<b>Visitor</b><br/>[Person]"])
    member(["<b>Member</b><br/>[Person]"])
    admin(["<b>Admin</b><br/>[Person]"])
    fonts["<b>Google Fonts</b><br/>[External System]<br/>Serves web fonts"]
    imgs["<b>Unsplash</b><br/>[External System]<br/>Serves stock photos"]
    subgraph boundary ["Foodly [Software System]"]
        ui["<b>Browser UI</b><br/>[Container: vanilla JavaScript and CSS]<br/>Search, AJAX reviews, comments and forms"]
        web["<b>Web App</b><br/>[Container: PHP 8.5 on Apache]<br/>Routes, controllers, views and JSON endpoints"]
        db[("<b>Database</b><br/>[Container: MySQL-compatible]<br/>App tables, sessions and uploaded images")]
    end

    visitor -->|"Browses pages using<br/>[HTTPS]"| ui
    member -->|"Posts and comments using<br/>[HTTPS]"| ui
    admin -->|"Manages content using<br/>[HTTPS]"| ui
    ui -->|"Requests pages and JSON from<br/>[HTTPS, form posts and fetch]"| web
    web -->|"Reads and writes rows using<br/>[SQL over TLS, PDO]"| db
    ui -->|"Loads fonts from<br/>[HTTPS]"| fonts
    ui -->|"Loads photos from<br/>[HTTPS]"| imgs

    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4external fill:#999999,stroke:#6b6b6b,color:#ffffff
    class visitor,member,admin c4person
    class ui,web,db c4container
    class fonts,imgs c4external
    style boundary fill:none,stroke:#444444,stroke-dasharray:5 5
```

## Elements

| Element | Type | Technology | Responsibility |
|---------|------|------------|----------------|
| Browser UI | Container | Vanilla JavaScript (`MVC/public/js/`), one stylesheet (`MVC/public/css/style.css`) | Search as you type, AJAX reviews and comments, admin inline actions |
| Web App | Container | PHP 8.5 with Apache, built from `Dockerfile.vercel` | Serves every page and JSON endpoint; runs the start script that prepares the database |
| Database | Container | MySQL-compatible (TiDB Cloud Starter live, MySQL 8.4 in CI) | Seven app tables, `app_sessions` and `app_uploads` |
| Visitor, Member, Admin | Person | Browser | Users of the system, by role |
| Google Fonts | External system | HTTPS | Web fonts |
| Unsplash | External system | HTTPS | Stock photos |

## Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| Visitor, Member, Admin | Browser UI | Use the pages | HTTPS |
| Browser UI | Web App | Requests pages; sends forms; calls `api/...` routes with `fetch` and the `X-CSRF-Token` header | HTTPS |
| Web App | Database | Reads and writes data with prepared statements | SQL over TLS, PDO |
| Browser UI | Google Fonts | Loads fonts | HTTPS |
| Browser UI | Unsplash | Loads photos | HTTPS |

The database connection is set by environment variables (`DB_HOST`, `DB_PORT`, `DB_NAME`,
`DB_USER`, `DB_PASS`, `DB_SSL`, or `DATABASE_URL`). Values are never written in the docs.

## Component diagrams

- Web App: [03-component.md](03-component.md)
- Browser UI: no component diagram. It is a few scripts and one stylesheet, and each script is
  listed in the [building block view](../02-arc42/05-building-block-view.md).
- Database: no component diagram. It is tables only; see [04-code.md](04-code.md).

**Evidence:** `MVC/index.php`, `Dockerfile.vercel`, `MVC/config/db.php`, `MVC/database/schema.sql`,
`MVC/database/hosting.sql`, `MVC/public/js/`, `MVC/public/css/style.css`, `.github/workflows/tests.yml`
