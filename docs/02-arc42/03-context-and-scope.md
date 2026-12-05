# 3. Context and scope

Purpose: show who uses Foodly, what it talks to, and where its boundary lies.

## Business context

Foodly lets visitors read about restaurants and their menu items. Members join in: they review
menu items and restaurants, and they share food experiences. Admins keep the content in order.
The code has no payment, ordering or delivery features.

| Partner or user | Input to the system | Output from the system |
|-----------------|---------------------|------------------------|
| Visitor | Page requests, search queries | HTML pages, search results as JSON |
| Member | Registration, reviews, food experience posts and comments, profile changes | Own content, and short flash messages on the next page |
| Admin | Restaurant, menu and member changes, moderation actions | Dashboard and list pages |

## Technical context

The app makes no server-side calls to other services. It talks to one database. Two external
services load in the browser: Google Fonts and Unsplash images.

Diagram: [C4 Level 1: System context](../03-c4-model/01-system-context.md).

| Interface | Protocol / format | Channel |
|-----------|-------------------|---------|
| Browser to Foodly | HTTP requests, HTML, JSON from the `api/` routes, uploaded images | HTTPS |
| Foodly to database | SQL through PDO, with prepared statements | TLS (on by default for `*.tidbcloud.com` hosts; `DB_SSL` sets it) |
| Maintainer to Vercel | Deploys the container image | Vercel CLI |
| Browser to Google Fonts and Unsplash | Font files, image files | HTTPS |
| GitHub Actions to the test database | PHPUnit against `php -S` and against the built image | MySQL on port 3399 in CI |

## Scope

In scope: the PHP app in `MVC/`, its schema and hosting tables in `MVC/database/`, the container
image and its scripts (`Dockerfile.vercel`, `deploy/`), and the tests in `tests/`.

Out of scope: the Vercel and TiDB Cloud platforms themselves, the browser, and the demo content in
`MVC/database/seed.sql`.

**Evidence:** `MVC/config/db.php`, `MVC/views/layouts/header.php`, `MVC/database/seed.sql`,
`vercel.json`, `.github/workflows/tests.yml`, `README.md`
