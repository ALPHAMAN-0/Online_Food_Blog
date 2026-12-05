# C4 Level 1: System context, Foodly and its users

This diagram shows Foodly as one box, the three kinds of user who open it, the maintainer who
deploys it, and the external services its pages load. It is for everyone.

```mermaid
flowchart TB
    visitor(["<b>Visitor</b><br/>[Person]<br/>Browses restaurants, menu items and posts"])
    member(["<b>Member</b><br/>[Person]<br/>Writes reviews and food experience posts"])
    admin(["<b>Admin</b><br/>[Person]<br/>Manages restaurants, menu items, members and content"])
    maintainer(["<b>Maintainer</b><br/>[Person]<br/>Deploys the container image"])
    shop["<b>Foodly</b><br/>[Software System]<br/>Food blog with reviews, posts and an admin area"]
    vercel["<b>Vercel</b><br/>[External System]<br/>Runs the container image and routes HTTPS traffic"]
    fonts["<b>Google Fonts</b><br/>[External System]<br/>Serves the web fonts"]
    imgs["<b>Unsplash</b><br/>[External System]<br/>Serves stock photos used in pages"]

    visitor -->|"Browses pages using<br/>[HTTPS]"| shop
    member -->|"Posts reviews and posts using<br/>[HTTPS]"| shop
    admin -->|"Manages content using<br/>[HTTPS]"| shop
    maintainer -->|"Deploys with the Vercel CLI<br/>[HTTPS]"| vercel
    vercel -->|"Runs the container image for<br/>[HTTPS]"| shop
    shop -->|"Loads fonts from<br/>[HTTPS]"| fonts
    shop -->|"Loads photos from<br/>[HTTPS]"| imgs

    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4system fill:#1168bd,stroke:#0b4884,color:#ffffff
    classDef c4external fill:#999999,stroke:#6b6b6b,color:#ffffff
    class visitor,member,admin,maintainer c4person
    class shop c4system
    class vercel,fonts,imgs c4external
```

## Elements

| Element | Type | Technology | Responsibility |
|---------|------|------------|----------------|
| Visitor | Person | Browser | Reads restaurants, menu items, food posts and reviews; searches |
| Member | Person | Browser | Everything a visitor does, plus reviews, posts, comments and profile |
| Admin | Person | Browser | Dashboard, restaurant and menu CRUD, member removal, moderation |
| Maintainer | Person | Vercel CLI | Deploys the code from a copy without git |
| Foodly | Software system | PHP 8.5 and MySQL-compatible database | The food blog |
| Vercel | External system | Container runtime, region `sin1` | Runs the image built from `Dockerfile.vercel` |
| Google Fonts | External system | Web fonts over HTTPS | Font files loaded by the page header |
| Unsplash | External system | Image host over HTTPS | Photo URLs in seed data and views |

## Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| Visitor, Member, Admin | Foodly | Browse pages, post forms and AJAX calls | HTTPS |
| Maintainer | Vercel | Deploys the image | Vercel CLI (`vercel deploy --prod`) |
| Vercel | Foodly | Runs the container and routes traffic | HTTPS |
| Foodly | Google Fonts | Loads fonts in the browser | HTTPS (`fonts.googleapis.com`) |
| Foodly | Unsplash | Loads photos in the browser | HTTPS |

Foodly makes no server-side calls to other services. It has no payment, ordering or delivery
features in the code that was read.

**Evidence:** `MVC/views/layouts/header.php`, `MVC/database/seed.sql`, `MVC/views/home/index.php`,
`vercel.json`, `CLAUDE.md`, `README.md`
