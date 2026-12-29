# AGENTS.md

`vtech9/sommelier` is a public Laravel package (GitHub, Packagist) for recommendations, in the style of Scout: one `Scenario` API, an `Engine` contract, `gorse` and `null` drivers.
Hosts use the package contract; the package never depends on a host.
The private team workspace that the brief names holds the shared rules: read its `AGENTS.md`, then `.ai/rules/sommelier.md`.

## Rules

- The package is public and neutral: no host name, `performer`, `member`, `gender`, `site` or product term in `src/`, `config/` or rules. `tests/ArchTest.php` checks it.
- No local feedback rows and no `database` engine. Feedback goes only to the engine.
- Host interfaces take string ids, never host models.
- Code from the earlier Gorse package moves in as the `gorse` driver: fit each part to `Scenario` and `Engine`, never copy a file blindly.
- Commit no `composer.lock`.
- Read a host application's code only to learn behaviour. Never run Artisan, tests or queries there.
- PHP 8.5 or later (CI runs 8.6). Boost is not installed: use installed source and official docs.

## Commands and tests

```bash
composer update                        # when vendor/ is absent
composer lint                          # Rector and Pint
vendor/bin/pest <test file>            # focused test
```

Tests run on Testbench. Run Pint on changed files.
The full run, `composer test:task`, is only when Yaniv asks.

## Release and limits

A push deploys nothing; CI runs by hand and two times a month. Push, tag or open a PR only on request.
Write only in this repository.
