# ADR-0001: Record architecture decisions

**Date**: 2026-12-05
**Status**: accepted
**Deciders**: repository maintainers
**Backfilled**: yes, reconstructed from the code on 2026-12-05. The original decision date is unknown; the date above is the date these records were written.

## Context
The architecture choices of Foodly are spread over the code, `ARCHITECTURE.md`,
`README.md`, `CLAUDE.md` and `Dockerfile.vercel`. Some reasons are only in
code comments. No file records when a choice was made, what was considered, or
whether it still applies. New contributors have to rediscover these reasons.

## Decision
We keep architecture decisions as short ADR files in `docs/adr/`, in the Nygard
format from adr.github.io. Each file has a number, a date, a status, the context,
the decision, the alternatives and the consequences.

## Alternatives Considered
### Alternative 1: Keep decisions only in ARCHITECTURE.md
- **Pros**: The file already exists and lists the structure.
- **Cons**: It has no status, no date and no history. Changing a decision rewrites the old reason.
- **Why not**: The repo needs a place where an old decision stays visible after it changes.

### Alternative 2: Keep decisions in a wiki or issue tracker
- **Pros**: Easy to edit and discuss.
- **Cons**: Lives outside the repo, so it drifts from the code. It is not reviewed with code changes.
- **Why not**: (inferred) The team keeps docs in the repo, as the other Markdown files show.

## Consequences
### Positive
- Each decision has one file with a status and a date.
- Decisions change in the same pull request as the code.
### Negative
- Authors must write a record for each significant change.
### Risks
- Records can go stale if nobody updates them. The docs index lists each record so gaps are visible.
