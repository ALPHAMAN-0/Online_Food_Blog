# C4 model

The C4 model (see [c4model.com](https://c4model.com)) shows the architecture as maps at
different zoom levels. Each level answers a different question, and each page below is one level.

| Level | Page | Shows | Audience |
|-------|------|-------|----------|
| 1 | [01-system-context.md](01-system-context.md) | Foodly as one box, its users and the external systems it uses | Everyone |
| 2 | [02-container.md](02-container.md) | The runnable parts (browser UI, web app, database) and how they talk | Technical people |
| 3 | [03-component.md](03-component.md) | The main parts inside the web app container | Developers |
| 4 | [04-code.md](04-code.md) | The core domain model (database tables as classes) | Developers |
| + | [05-deployment.md](05-deployment.md) | Where the containers run: Vercel, TiDB Cloud, the browser | Developers, operators |

## Names used on every page

| Name | Type | Meaning |
|------|------|---------|
| Visitor | Person | Browses without logging in |
| Member | Person | Logged in with the member role |
| Admin | Person | Logged in with the admin role |
| Maintainer | Person | Deploys the code |
| Foodly | Software system | This application |
| Browser UI | Container | Vanilla JavaScript and one CSS file, run in the visitor's browser |
| Web App | Container | PHP 8.5 on Apache, served from the container image |
| Database | Container | MySQL-compatible database (TiDB Cloud in the live site, MySQL 8.4 in tests) |
| Google Fonts | External system | Serves the web fonts the pages load |
| Unsplash | External system | Serves the stock photos used in some pages |
| Vercel | External system | Runs the container image and routes HTTPS traffic to it |

## Legend

```mermaid
flowchart LR
    p(["<b>Person</b>"])
    s["<b>Software system</b><br/>this one"]
    c["<b>Container</b>"]
    k["<b>Component</b>"]
    x["<b>External system</b>"]
    d[("<b>Data store</b>")]
    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4system fill:#1168bd,stroke:#0b4884,color:#ffffff
    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4component fill:#85bbf0,stroke:#5d82a8,color:#000000
    classDef c4external fill:#999999,stroke:#6b6b6b,color:#ffffff
    class p c4person
    class s c4system
    class c,d c4container
    class k c4component
    class x c4external
```

## Notation rules

1. Every element shows its name, its type in brackets, its technology (for containers and
   components) and a one-line responsibility.
2. Every arrow points one way and has a label: what it does, plus the protocol or technology.
3. Every diagram has a heading that says its level and scope.
4. At most about 15 to 20 elements per diagram.
5. Same names everywhere: in all levels, in arc42, in ADRs and in the RTM.
6. Only what exists. Every element and arrow is backed by code or config, and the page lists
   the evidence paths.
