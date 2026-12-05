# Architecture (arc42)

This folder holds the architecture of Foodly in the arc42 structure. Foodly is a PHP 8 web app with
no framework. A single front controller, `MVC/index.php`, routes each request to a controller file.
Controllers read and write data through PDO model classes and render PHP view templates. The app
runs as a container on Vercel's container runtime, and its data lives in a MySQL-compatible database
(TiDB Cloud on the live site). Sessions and uploaded images are stored in the database, so the app
works on hosts with no lasting disk.

## Sections

| § | Section | Summary for Foodly |
|---|---------|--------------------|
| 1 | [Introduction and goals](01-introduction-and-goals.md) | Online food blog for visitors, members and admins; security, serverless operation, simplicity and tests as the top goals |
| 2 | [Architecture constraints](02-architecture-constraints.md) | PHP 8 without a framework, MySQL-compatible database, Vercel region `sin1`, 2 MB JPEG or PNG uploads |
| 3 | [Context and scope](03-context-and-scope.md) | Visitors, members and admins; one database; Google Fonts and Unsplash in the browser |
| 4 | [Solution strategy](04-solution-strategy.md) | Hand-rolled MVC, database sessions and uploads, one container image, database set up on start |
| 5 | [Building block view](05-building-block-view.md) | Front controller, config, controllers, models, views, public files, database setup, container files |
| 6 | [Runtime view](06-runtime-view.md) | Login with Remember Me, posting a review, container start, search |
| 7 | [Deployment view](07-deployment-view.md) | Build from `Dockerfile.vercel`, Vercel region, CI, environment variables, local runs |
| 8 | [Crosscutting concepts](08-crosscutting-concepts.md) | Sessions, access checks, CSRF, validation, escaping, persistence, errors, headers |
| 9 | [Architecture decisions](09-architecture-decisions.md) | The six ADRs, with their status and date |
| 10 | [Quality requirements](10-quality-requirements.md) | Quality tree and seven checkable scenarios |
| 11 | [Risks and technical debt](11-risks-and-technical-debt.md) | Thirteen items, from login rate limits to the README's local Docker route |
| 12 | [Glossary](12-glossary.md) | Domain terms (review, food experience, seed) and architecture terms (ADR, MADR, RTM) |

## Quick tour

Read sections 1, 3, 4 and 5 for a ten-minute overview. Then open the
[C4 Level 2](../03-c4-model/02-container.md) diagram.

The requirements are in the [RTM](../05-rtm/README.md). The decision records are in the
[ADR folder](../04-adr/README.md).
