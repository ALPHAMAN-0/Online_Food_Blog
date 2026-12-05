# ADR-0002: Hand-rolled PHP MVC without a framework

**Date**: unknown
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown.

## Context
Foodly is a small web app with about 36 controllers, 7 models and a few dozen
pages and AJAX endpoints. It was built as a course project. The README says the
stack is "PHP 8 (no framework, hand-rolled MVC)". The code has one front controller,
`MVC/index.php`, which matches routes with `if` and `elseif`. Each page has a
controller, a view and a model class per table. Access checks are called inside
each controller.

## Decision
We use plain PHP 8 with a hand-rolled MVC structure and no web framework. Every
request enters at `MVC/index.php`, and each route maps to one controller file.

## Alternatives Considered
### Alternative 1: A full PHP framework such as Laravel or Symfony
- **Pros**: Built-in routing, authentication, validation and migrations. Fewer parts to write.
- **Cons**: More concepts to learn. Larger dependency tree. Framework upgrades to plan for.
- **Why not**: (inferred) The README names the hand-rolled design. The composer file has no framework package.

### Alternative 2: Plain PHP pages with no MVC split
- **Pros**: The least code to write.
- **Cons**: Access checks and SQL would repeat in each page. Views would hold database code.
- **Why not**: (inferred) The repo separates controllers, models and views into folders, and `ARCHITECTURE.md` documents that split.

## Consequences
### Positive
- A request is easy to trace: front controller, then controller, model and view.
- No framework upgrade cycle. The only runtime requirements are PHP and three extensions.
### Negative
- Routing, validation and access checks are written by hand in each file.
- The route chain in `MVC/index.php` grows with each new page.
### Risks
- A new controller may miss a login or role check. The feature tests cover many pages, but not every route.
