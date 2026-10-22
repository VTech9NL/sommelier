# AGENTS.md

The workspace `AGENTS.md` and the shared rules in the workspace `rules/` apply first. This clone links the shared rules at `.ai/rules/workspace/`. This file and `.ai/` hold only the material of this repository.

`vtech9/sommelier` is a private Laravel package. It gives recommendations through one `Scenario` API and an `Engine` contract, in the style of Scout. It has a `gorse` driver and a `null` driver. It knows no host application: it has no DSC name and no dependency on `dsc-core`. The design is `designs/dsc-core-design.md` §6.9.1, and the plan is `plans/dsc-core/phase-3-sommelier.md`, in the workspace.

## How to work

1. Act as the agent `.ai/agents/sommelier.md` (the workspace `agents/sommelier.md`). It has the scope, the limits and the checks.
2. Read `.ai/rules/index.md`, and each rule file whose glob covers the paths of the task.
3. A new process rule goes in the workspace `rules/`, not here (`rules/knowledge.md`).

The workspace `scripts/clone.sh` makes the links `docs/`, `.ai/rules/workspace`, `.ai/agents/` and `.agents/skills/`, and the pointers in `.claude/`. They are not in Git.

## Development

```bash
composer update    # install; the package commits no composer.lock
composer lint      # rector, pint
composer test      # the gate: lint, types, type coverage, tests at 100% coverage
```

The tests use Orchestra Testbench and need a coverage driver. Herd loads Xdebug only through `herd coverage`. On a Herd machine, run the last step of the gate as:

```bash
XDEBUG_MODE=coverage herd coverage vendor/bin/pest --parallel --coverage --exactly=100.0
```
