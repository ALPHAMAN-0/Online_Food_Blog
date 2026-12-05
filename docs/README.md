# Foodly documentation

These docs describe the Foodly online food blog: a hand-rolled PHP MVC web app
with a MySQL-compatible database, deployed as a container. They were written from
the code, config and README on 2026-12-05. Start with the
[architecture index](architecture/README.md).

## What is here

| Folder or file | What it holds |
|----------------|---------------|
| [architecture/](architecture/README.md) | arc42 architecture documentation, sections 1 to 12 |
| [adr/](adr/README.md) | Architecture Decision Records and the ADR template |
| [requirements/traceability-matrix.md](requirements/traceability-matrix.md) | Requirements traceability matrix: requirements, design, code, tests and status |

The project's own notes stay where they are: `README.md`, `ARCHITECTURE.md`,
`CLAUDE.md` and the short notes at the repo root (`Config.md`, `Controllers.md`,
`Database.md`, `Models.md`, `Public.md`, `Router.md`, `Views.md`, `Instruction.md`).
These docs link to them and do not replace them.

## Docs as code

- Docs live in this repo, next to the code they describe.
- Docs are Markdown. Diagrams use Mermaid, which renders on GitHub.
- A change to behaviour, structure or deployment updates the docs in the same
  pull request as the code.
- A new architectural decision gets a new ADR. An accepted ADR is never
  rewritten. To change a decision, write a new ADR that supersedes the old one
  and mark the old one as superseded.
- Every new requirement gets a row in the
  [requirements traceability matrix](requirements/traceability-matrix.md).
- Paths in the docs are repo-relative and must exist in the repo.
