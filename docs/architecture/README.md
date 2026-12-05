# Architecture (arc42)

This folder holds the architecture of Foodly in the arc42 structure. Foodly is a
PHP 8 web app with no framework. A single front controller, `MVC/index.php`,
routes each request to a controller file. Controllers read and write data
through PDO model classes and render PHP view templates. The app runs as a
container on Vercel's container runtime, and its data lives in a MySQL-compatible
database (TiDB Cloud in the live deployment). Sessions and uploaded images are
stored in the database, so the app works on hosts with no lasting disk.

## Sections

1. [Introduction and goals](01-introduction-and-goals.md)
2. [Architecture constraints](02-architecture-constraints.md)
3. [Context and scope](03-context-and-scope.md)
4. [Solution strategy](04-solution-strategy.md)
5. [Building block view](05-building-block-view.md)
6. [Runtime view](06-runtime-view.md)
7. [Deployment view](07-deployment-view.md)
8. [Crosscutting concepts](08-crosscutting-concepts.md)
9. [Architecture decisions](09-architecture-decisions.md)
10. [Quality requirements](10-quality-requirements.md)
11. [Risks and technical debt](11-risks-and-technical-debt.md)
12. [Glossary](12-glossary.md)

The decision records are in the [ADR folder](../adr/README.md).
