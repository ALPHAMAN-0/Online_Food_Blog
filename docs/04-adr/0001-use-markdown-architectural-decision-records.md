---
status: accepted
date: 2026-09-06
decision-makers: project maintainers
---

# Use Markdown Architectural Decision Records

## Context and Problem Statement

The architecture choices of Foodly are spread over the code, `ARCHITECTURE.md`, `README.md`,
`CLAUDE.md` and `Dockerfile.vercel`. Some reasons appear only in code comments. No file records
when a choice was made, what was considered, or whether it still applies. How should decisions
be recorded so they stay next to the code and are easy to review?

## Decision Drivers

* An old decision must stay visible after it changes.
* The record must live in the repository and change with the code.
* Each record must show the options and the reasons, not only the result.

## Considered Options

* MADR (Markdown Architectural Decision Records) in `docs/04-adr/`
* Nygard-style ADRs in `docs/adr/`
* Keep decisions only in `ARCHITECTURE.md`
* A wiki or issue tracker outside the repository

## Decision Outcome

Chosen option: "MADR in `docs/04-adr/`", because it is plain Markdown that lives in the
repository, is reviewed with the code, and has a known structure that records options and
trade-offs, not only the result.

This record replaces the Nygard-format record `0001-record-architecture-decisions.md`, which
was written on 2026-12-05 in `docs/adr/`. The decision is the same: keep ADRs in the repository.
The format and the date changed.

### Consequences

* Good, because every significant decision has a dated, reviewable record.
* Good, because new contributors can read why the design is the way it is.
* Good, because a decision that changes is kept as history through a superseding record.
* Bad, because each significant change needs a short extra document.

### Confirmation

A change to the architecture includes a new ADR, and the [ADR index](README.md) lists every
record. Reviewers check this with the Docs as Code checklist in
[01-docs-as-code](../01-docs-as-code/README.md).

## Pros and Cons of the Options

### MADR in `docs/04-adr/`

* Good, because it is plain Markdown with front matter and fixed sections.
* Good, because the checker in the documentation skill can verify the sections.
* Bad, because a MADR record is longer than a short Nygard record.

### Nygard-style ADRs

* Good, because a record is short: context, decision, consequences.
* Bad, because it does not require a fixed section for the options that were considered, so
  options can be left out (inferred).

### Keep decisions only in `ARCHITECTURE.md`

* Good, because the file already exists.
* Bad, because it has no status, no date and no history. Changing a decision rewrites the old
  reason.

### A wiki or issue tracker outside the repository

* Good, because it is easy to edit and discuss.
* Bad, because it drifts from the code and is not reviewed with code changes (inferred).

## More Information

Backfilled on 2026-12-06 from the code and converted to MADR on 2026-12-06. Evidence:
`ARCHITECTURE.md` (first added 2026-09-06), `docs/adr/0001-record-architecture-decisions.md`
(the 2026-12-05 record this replaces, first added 2026-12-05). The original reasoning was not
recorded; points marked (inferred) are reconstructed. The date is the earliest git evidence of
architecture notes kept in the repository.

MADR: https://adr.github.io/madr/
