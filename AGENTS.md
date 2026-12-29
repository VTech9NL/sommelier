# sommelier

**Spend nothing.** In development and tests, never make a paid call or run a real flow that costs money (AI models, payments, payouts, calls, messages, provider sessions). Use `RECOMMENDER_DRIVER=null` or `src/Testing/FakeEngine.php`. If no demo or fake exists, stop and ask Yaniv.

`vtech9/sommelier`: a public Laravel package for recommendations (`gorse` and `null` drivers). PHP 8.5 or later, Testbench, no database.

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
