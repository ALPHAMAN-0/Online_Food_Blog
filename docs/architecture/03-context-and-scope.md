# 3. Context and scope

## Business context

Foodly lets visitors read about restaurants and their menu items. Members
join in: they review menu items and restaurants, and they share food
experiences. Admins keep the content in order. The app has no payment, ordering
or delivery features in the code that was read.

| Partner or user | Input to the system | Output from the system |
|-----------------|--------------------|------------------------|
| Visitor | Page requests, search queries | HTML pages, search results as JSON |
| Member | Registration, reviews, food experience posts and comments, profile | Own content, and short flash messages on the next page |
| Admin | Restaurant, menu and member changes, moderation actions | Dashboard and list pages |

## Technical context

The app makes no server-side calls to other services. It talks to one database.
Two external assets load in the browser: Google Fonts and images from Unsplash.

```mermaid
flowchart LR
    Browser["Browser of visitor member or admin"] -->|HTTPS| Vercel["Vercel container runtime"]
    Vercel --> App["Foodly PHP app in Apache"]
    App -->|PDO with TLS| DB["TiDB Cloud or MySQL database"]
    Browser -->|page assets| Fonts["Google Fonts and Unsplash images"]
    Dev["Maintainer"] -->|Vercel CLI deploy| Vercel
    Dev -->|git push| GH["GitHub Actions tests"]
    GH -->|builds image and runs tests| App
```

| Channel | Partner | Protocol and data |
|---------|---------|-------------------|
| HTTP | Browser | HTTP requests, HTML, JSON from the api routes, uploaded images |
| PDO | MySQL-compatible database | SQL over TLS when `DB_SSL` is on or the host is a TiDB Cloud host |
| Vercel CLI | Vercel project | Deploys the image |
| GitHub Actions | Test runner | Runs PHPUnit against `php -S` and against the built image |

## Scope

In scope: the PHP app in `MVC/`, its schema and hosting tables in
`MVC/database/`, the production image (`Dockerfile.vercel`, `deploy/`), and the
tests in `tests/`.

Out of scope: the Vercel and TiDB Cloud platforms themselves, the browser, and
the demo content in `MVC/database/seed.sql`.
