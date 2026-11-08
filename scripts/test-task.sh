#!/usr/bin/env bash
set -euo pipefail
export COMPOSER_PROCESS_TIMEOUT=0
cd "$(dirname "$0")/.."
processes="${PEST_PROCESSES:-4}"
if ! [[ "$processes" =~ ^[1-9][0-9]*$ ]]; then
    printf '%s\n' 'PEST_PROCESSES must be a positive integer.' >&2
    exit 1
fi
composer test:lint
composer test:types
composer test:type-coverage
LARAVEL_PARALLEL_TESTING=1 LARAVEL_PARALLEL_TESTING_DROP_DATABASES=1 XDEBUG_MODE=off php -d pcov.enabled=0 -d memory_limit=3G vendor/bin/pest --parallel --processes="$processes" --no-coverage --passthru-php="'-d' 'memory_limit=3G' '-d' 'pcov.enabled=0'"
php scripts/diff-coverage.php --run --source=src/ --source=config/ "$@"
