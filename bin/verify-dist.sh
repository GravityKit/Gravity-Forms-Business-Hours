#!/usr/bin/env bash
# Checks the files WordPress.org will receive. With no .distignore, the 10up
# deploy action packages `git archive`, so .gitattributes export-ignore rules
# decide what ships. This builds the same archive and checks it both ways:
# every runtime file is present, and no development file leaked in.
set -euo pipefail

files=$(git archive --format=tar HEAD | tar -t)

required=(
	gravity-forms-business-hours.php
	class-gf-business-hours.php
	class-gf-field-business-hours.php
	helper-functions.php
	readme.txt
	assets/css/admin.css
	assets/css/output.css
	assets/css/public.css
	assets/js/public.js
	assets/js/public.min.js
)

forbidden_pattern='^(\.circleci|\.github|\.wordpress-org|\.gktools\.json|\.gkunit|bin/|tests/|vendor/|node_modules|assets/css/source|Gruntfile\.js|package(-lock)?\.json|composer\.(json|lock)|phpunit\.xml|readme\.md|languages/|.*\.po$|.*\.pot$)'

status=0

for file in "${required[@]}"; do
	if ! grep -qxF "$file" <<<"$files"; then
		echo "Missing from the package: $file"
		status=1
	fi
done

leaked=$(grep -E "$forbidden_pattern" <<<"$files" || true)
if [ -n "$leaked" ]; then
	echo "Development files in the package:"
	echo "$leaked"
	status=1
fi

if [ "$status" -eq 0 ]; then
	echo "Package OK: $(wc -l <<<"$files" | tr -d ' ') entries."
fi

exit "$status"
