# Foodly: documentation

Foodly is an online food blog built as a PHP 8 web app with a hand-rolled MVC
structure and no framework. Visitors browse restaurants and menu items, members
post reviews and food experience posts, and admins manage the content. The app
runs as one container image and stores its data in a MySQL-compatible database.

## The five pillars

| # | Pillar | What it answers | Start here |
|---|--------|-----------------|------------|
| 1 | Docs as Code | How these docs are written, reviewed and kept current | [01-docs-as-code](01-docs-as-code/README.md) |
| 2 | arc42 | The whole architecture, in 12 standard sections | [02-arc42](02-arc42/README.md) |
| 3 | C4 model | Architecture diagrams: context, containers, components, code | [03-c4-model](03-c4-model/README.md) |
| 4 | ADR (MADR) | Why each significant technical decision was made | [04-adr](04-adr/README.md) |
| 5 | RTM | Requirement, design, code, test, and the gaps | [05-rtm](05-rtm/README.md) |

## Where to start

| You are... | Read |
|------------|------|
| New to the project | [arc42 section 1](02-arc42/01-introduction-and-goals.md), then [C4 Level 1](03-c4-model/01-system-context.md) and [Level 2](03-c4-model/02-container.md) |
| About to change the code | [Docs as Code guide](01-docs-as-code/README.md) and [ADR index](04-adr/README.md) |
| Reviewing or testing | [Traceability matrix](05-rtm/README.md) |
| Running or deploying it | [arc42 section 7 Deployment view](02-arc42/07-deployment-view.md) |

## Other documentation

These files were not written by the documentation pillars. They stay where they are.

- [README.md](../README.md): the project's own readme, with setup, seeded accounts, deploy steps and the test commands.
- [ARCHITECTURE.md](../ARCHITECTURE.md): an earlier architecture note with a directory map and entry points.
- [CLAUDE.md](../CLAUDE.md): short working notes for the repository (commands, rules, files to read first).
- [Instruction.md](../Instruction.md): an earlier setup note for generating project docs.
- Short notes at the repository root: [Config.md](../Config.md), [Controllers.md](../Controllers.md), [Database.md](../Database.md), [Models.md](../Models.md), [Public.md](../Public.md), [Router.md](../Router.md), [Views.md](../Views.md). Each gives the path of one folder.
- [folder_structure.png](../folder_structure.png) and [system_architecture.png](../system_architecture.png): images of the folder layout and the system. They were not reviewed for these docs.

## Status

| Generated | Commit | Scope |
|-----------|--------|-------|
| 2026-12-06 | `f755e9e` | Whole repository. Moved from the 2026-12-05 layout (arc42 in `docs/architecture/`, ADRs in `docs/adr/`, RTM in `docs/requirements/`) to the five pillars. Facts re-checked against the code. |
