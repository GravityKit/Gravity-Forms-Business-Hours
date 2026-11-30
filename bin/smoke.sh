#!/usr/bin/env bash
# Boots WordPress with wp-env, activates Gravity Forms and this plugin, and runs tests/smoke/smoke.php.
# Gravity Forms must be unzipped at .tmp/gravityforms first (CI downloads the latest release there).
set -euo pipefail

if [ ! -f .tmp/gravityforms/gravityforms.php ]; then
	echo "Gravity Forms not found at .tmp/gravityforms."
	exit 1
fi

# Docker pulls and database setup sometimes fail on a first start.
started=0
for attempt in 1 2 3; do
	if npx wp-env start; then
		started=1
		break
	fi
	echo "wp-env start failed (attempt ${attempt}); retrying."
	sleep 5
done

if [ "$started" -ne 1 ]; then
	echo "wp-env did not start."
	exit 1
fi

npx wp-env run cli wp plugin activate gravityforms gravity-forms-business-hours
npx wp-env run cli wp eval-file wp-content/plugins/gravity-forms-business-hours/tests/smoke/smoke.php
