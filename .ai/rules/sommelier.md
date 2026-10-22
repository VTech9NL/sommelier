# Sommelier

These rules add to the workspace rules (`.ai/rules/workspace/`) for this package.

1. Use no word of a host application in `src/` or `config/`: no `dsc`, `performer`, `member`, `gender`, `site`. Check: `tests/ArchTest.php`.
2. Do not depend on `dsc-core` or on any other host application. The interfaces take ids (strings), never host models.
3. Use the namespace `Vtech9\Sommelier\`.
4. Read `env()` only in `config/`. `RECOMMENDER_DRIVER` selects the driver (`gorse` or `null`); the default is `null`.
5. Store no feedback rows, and write no `database` engine. Feedback goes to the engine only.
6. Never throw to the host for an engine failure. A scenario gives its fallback, or an empty result.
7. Make each job safe to run two times, with no delay or backoff of more than 15 minutes, and an end in 90 seconds. Read the queue connection and name from config.
8. Keep line coverage and type coverage at 100%. The gate is `composer test`.
9. Use LaraGorse only as the reference for the Gorse API and its behaviour. Do not copy its files.
10. Commit no `composer.lock`. A package lets the host resolve the versions.
