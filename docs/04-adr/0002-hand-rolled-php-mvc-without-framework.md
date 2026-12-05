---
status: accepted
date: 2026-05-14
decision-makers: project maintainers
---

# Hand-rolled PHP MVC without a framework

## Context and Problem Statement

Foodly is a small web app: 36 controller files, 7 model classes and a few dozen pages and AJAX
endpoints. It was built as a course project. Which structure should the PHP code use: a full
framework, plain pages, or a small hand-written MVC?

## Decision Drivers

* A small team and a small schema.
* Few runtime dependencies (PHP extensions only).
* Code that a reader can trace from request to response.

## Considered Options

* Plain PHP 8, a hand-rolled MVC structure, no framework
* A full PHP framework such as Laravel or Symfony
* Plain PHP pages with no MVC split

## Decision Outcome

Chosen option: "Plain PHP 8, a hand-rolled MVC structure, no framework", because the app is small,
the README names this design, and the code has no framework package. Every request enters at
`MVC/index.php`, and each route maps to one controller file.

### Consequences

* Good, because a request is easy to trace: front controller, then controller, model and view.
* Good, because there is no framework upgrade cycle. The runtime needs PHP and three extensions.
* Bad, because routing, validation and access checks are written by hand in each file.
* Bad, because the route chain in `MVC/index.php` grows with each new page (38 branches now).
* Bad, because a new controller may miss a login or role check. The feature tests cover many
  pages, but not every route.

### Confirmation

`composer.json` lists no framework package, `MVC/index.php` is the only entry point, and each
controller under `MVC/controllers/` is reached through a route branch there. The feature suite
(`tests/Feature/`) exercises most pages over HTTP.

## Pros and Cons of the Options

### A full PHP framework such as Laravel or Symfony

* Good, because routing, authentication, validation and migrations are built in.
* Good, because fewer parts to write by hand.
* Bad, because there are more concepts to learn and a larger dependency tree.
* Bad, because framework upgrades need planning (inferred: the README gives no reason).

### Plain PHP pages with no MVC split

* Good, because it is the least code to write.
* Bad, because access checks and SQL would repeat in each page, and views would hold database
  code (inferred).

## More Information

Backfilled on 2026-12-05 from the code and converted to MADR on 2026-12-06. Evidence:
`README.md` (Tech stack), `MVC/index.php` (first added 2026-05-14), `composer.json`,
`ARCHITECTURE.md`. The original reasoning was not recorded; points marked (inferred) are
reconstructed. The date is the first commit that added `MVC/index.php`.
