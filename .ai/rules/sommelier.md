---
paths:
  - '**'
---

# Sommelier

1. Use the namespace `Vtech9\Sommelier\`.
2. `RECOMMENDER_DRIVER` selects `gorse` or `null`. The default is `null`.
3. Never throw to the host for an engine failure. A scenario gives its fallback, or an empty result.
4. Limit each job to 90 seconds. No delay or backoff can exceed 15 minutes.
   Read the queue connection and name from config.
