# C4 Deployment: where the containers run in production

This supplementary diagram shows the live deployment, from the evidence in `Dockerfile.vercel`,
`vercel.json` and the README deploy steps. It is for developers and operators.

```mermaid
flowchart TB
    maintainer(["<b>Maintainer</b><br/>[Person]<br/>Deploys with the Vercel CLI"])
    browser(["<b>Visitor, Member, Admin</b><br/>[Person]<br/>Uses a web browser"])
    image["<b>Container image</b><br/>[Artifact: Dockerfile.vercel]<br/>php:8.5-apache with the MVC folder and deploy scripts"]
    subgraph vercel ["Vercel [Deployment node: container runtime, region sin1]"]
        app["<b>Web App</b><br/>[Container: PHP 8.5 on Apache]<br/>Serves pages and JSON; runs the start script first"]
    end
    subgraph tidb ["TiDB Cloud [Deployment node: managed MySQL-compatible database]"]
        dbI[("<b>Database</b><br/>[Container: MySQL-compatible]<br/>Same region as the Vercel function")]
    end

    maintainer -->|"Deploys with vercel deploy --prod<br/>[Vercel CLI]"| app
    image -->|"Runs as the container for<br/>[Container runtime]"| app
    browser -->|"Uses the site<br/>[HTTPS]"| app
    app -->|"Connects using the DB_* variables<br/>[TLS]"| dbI

    classDef c4person fill:#08427b,stroke:#052e56,color:#ffffff
    classDef c4container fill:#438dd5,stroke:#2e6295,color:#ffffff
    classDef c4artifact fill:#ffffff,stroke:#438dd5,color:#000000,stroke-dasharray:3 3
    class maintainer,browser c4person
    class app,dbI c4container
    class image c4artifact
    style vercel fill:none,stroke:#444444
    style tidb fill:none,stroke:#444444
```

Legend: the dashed box is the build artifact. The other colours follow the C4 notation in
[README.md](README.md).

## Elements

| Element | Type | Technology | Responsibility |
|---------|------|------------|----------------|
| Container image | Artifact | `Dockerfile.vercel` | One image: PHP 8.5 with Apache, `pdo_mysql`, the production PHP and Apache settings |
| Vercel | Deployment node | Container runtime, `vercel.json` region `sin1` | Runs the image and serves HTTPS |
| Web App | Container | PHP 8.5 on Apache | The application |
| TiDB Cloud | Deployment node | Starter cluster (managed, MySQL-compatible) | Hosts the database |
| Database | Container | MySQL-compatible | App tables, sessions and uploads |

## Relationships

| From | To | Description | Protocol / technology |
|------|----|-------------|-----------------------|
| Maintainer | Web App | Deploys a copy of the repository without `.git` | Vercel CLI |
| Container image | Web App | Runs as the container; `PORT` defaults to 80 | Container runtime |
| Visitor, Member, Admin | Web App | Use the site | HTTPS |
| Web App | Database | Connects with the `DB_*` or `TIDB_*` variables, or `DATABASE_URL` | TLS |

## Notes

- Sessions and uploaded images are stored in the database (`SESSION_DRIVER=db`,
  `UPLOAD_DRIVER=db`), so any instance can serve any request.
- The start script runs the installer on each start. It creates tables on a new database and
  never changes existing data (see [ADR-0005](../04-adr/0005-idempotent-database-install-on-start.md)).
- Local runs use the PHP built-in server or Apache with `MVC/` as the document root, against a
  database set up by hand. See [arc42 section 7](../02-arc42/07-deployment-view.md#local-runs).

**Evidence:** `Dockerfile.vercel`, `deploy/start.sh`, `deploy/apache.conf`, `vercel.json`,
`CLAUDE.md`, `README.md` (Deploying section), `MVC/config/db.php`
