# sommelier

`vtech9/sommelier`: a public Laravel package for recommendations (`gorse` and `null` drivers). PHP 8.5 or later, Testbench, no database.

## Find the flow of the code

Before you change behaviour, find the knowledge page of the code, also when the assignment names no page. Run it from this folder:

```bash
python3 ../scripts/context.py --path sommelier/<file> --role builder   # from the file that you change
python3 ../scripts/context.py --repo sommelier --find "<words>"        # from a question
```

The page gives the intended behaviour. If the code and the page differ, report it. Product words and decisions: `../GLOSSARY-MAP.md`. In a separate clone, `.ai/workspace-AGENTS.md` leads to the workspace.

## Neighbours

Hosts use its contract; it never depends on a host.

## Commands

```bash
composer update                # when vendor/ is absent; do not commit composer.lock
composer lint                  # Rector and Pint
vendor/bin/pest <test file>    # focused test
```

Run the full suite only when Yaniv asks.

## Deploy

A push deploys nothing. Push, tag or open a PR only on request.

**Hard limits:** public package: no host name or product term; write only here; never run anything in a host application.
