# AGENTS.md

`vtech9/sommelier` is a private Laravel package for recommendations, in the style of Scout.
It provides one `Scenario` API and an `Engine` contract, with `gorse` and `null` drivers.
A host application uses the package contract. The package has no dependency on `dsc-core` or another host application.
The package stays neutral: no host names or product terms in its source or rules.

## Shared sources and task input

The workspace is `/Users/harush/Projects/dsc-workspace`.
It is the one source of shared rules, skills and the knowledge base.
In a T3 worktree, `.ai/rules/workspace/`, `.agents/skills/` and `docs/` link to workspace sources.
If a link is missing, read the source file in the workspace directly.
Shared skills are in workspace `skills/`. A new process rule belongs in workspace `rules/`, never here.
This file holds the repository agent's scope, limits and checks. Do not load workspace `agents/sommelier.md` again.

Read the PRD, task list and pages named in the brief.
Build to workspace `designs/dsc-core-design.md` section 6.9.1 and the assigned plan in `plans/dsc-core/`.
The package plan is `plans/dsc-core/phase-3-sommelier.md`.
The knowledge base area is `docs/`; read a page only when the prompt names it or for a docs task.
Use the shared `knowledge-base` skill only for documentation tasks.
Use `test-suite-audit` only when the task calls for a test suite audit.

## Load only the rules of the task

1. Read `.ai/rules/workspace/load-map.md` and load the rows of your task.
2. Read `.ai/rules/index.md`. Load each repository rule whose paths match the task.
3. If present, read `.ai/laravel-boost.md` for generated installed-version facts. Shared rules win each conflict.

Load the union of matching rows once. Do not load all shared rules or coordinator instructions.
For a normal PHP flow, load the PHP, read/write flow and test rows.
Load the contract row for an Engine or driver contract change.
Load the queue, package setup or storage rows only when applicable.
At completion, load the commit/report row. Follow its review and report checks.

Boost is not installed. Testbench uses a vendor application base, and the generated MCP command requires a missing root `artisan`.
Use installed package source and official version documentation to check framework APIs.
If a later task adds Boost, keep its output separate from this file.
Set guideline paths to `.ai/laravel-boost.md` and skill paths to `.agents/skills` for every supported agent.
Never edit generated Boost output. Control it through `config/boost.php`, `boost.json` or `.ai/guidelines/`.
After an update, inspect the diff by workspace `rules/laravel-tooling.md`.

## Scope and limits

1. Write only in this repository, on the task branch. Read other repositories only.
2. Read `dscgirls` code only to learn current behaviour. Never use it as a dependency.
   Never run Artisan, tests or queries there.
3. Use no host words in `src/` or `config/`: no `dsc`, `performer`, `member`, `gender` or `site`.
   Check this boundary in `tests/ArchTest.php`.
4. Store no local feedback rows. Do not add a `database` engine. Send feedback only to the engine.
5. Use LaraGorse only as a reference for the Gorse API and its behaviour. Never copy its files.
   Its reference clone is the workspace sibling `laragorse/`.
6. Commit no `composer.lock`. A package lets the host resolve dependency versions.
7. Commit logical steps locally by the shared Git rules. Report to the coordinator.
   Never merge. Push or open a PR only on request.

## Repository facts

The stack is PHP 8.5, Laravel 13, Orchestra Testbench and Pest 5.
Code uses `Vtech9\Sommelier\` under `src/`; package configuration is in `config/sommelier.php`.
The Engine drivers include a circuit breaker, sync only on change and a fake for tests.
Host interfaces take string ids, never host models.
Read `.ai/rules/sommelier.md` for driver selection, engine failure fallback and queue limits.
It also holds the namespace and config boundary checks for package changes.

## Commands and checks

Run setup from this worktree:

```bash
/Users/harush/Projects/dsc-workspace/scripts/worktree-setup.sh sommelier
composer update
composer lint
vendor/bin/pest tests/Unit/Engines/NullEngineTest.php
composer test
```

The setup script makes the workspace links and local environment.
Use `composer update` to install dependencies when `vendor/` is absent. Do not commit the generated lock file.
`composer lint` runs Rector and Pint. Replace the example test path with the narrow flow test for the task.
`composer test` is the gate: lint checks, static analysis, 100% type coverage and 100% line coverage.
Before completion, run the gate by the shared rule unless the task brief gives a narrower check.
Run one gate per worktree at a time. Report the commands, results and any failure.

Tests use Orchestra Testbench. Check `phpunit.xml` and `tests/TestCase.php` before changing test setup.
The coverage step needs a coverage driver. Herd loads Xdebug only through `herd coverage`.
On Herd, run the gate's lint, types and type coverage steps, then use this coverage command:

```bash
composer test:lint
composer test:types
composer test:type-coverage
XDEBUG_MODE=coverage herd coverage vendor/bin/pest --parallel --coverage --exactly=100.0
```

Give the coordinator docs notes for changed flows, rules, limits and edge cases, with file paths.
