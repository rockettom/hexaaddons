#!/usr/bin/env bash
# Runs every *_test.php of this folder against a THROW-AWAY WordPress site (made by tests/ci/make-site.sh
# of HexaBuilder), in the order below, and prints one line for each.
#
#   tests/run-all.sh /path/to/wordpress [path/to/wp-cli.phar]
set -u
SITE="${1:?folder of the test WordPress}"; CLI="${2:-$HOME/.cache/hexa-tests/wp-cli.phar}"
cd "$(dirname "$0")"
wp() { php -d memory_limit=512M "$CLI" --allow-root --path="$SITE" "$@"; }
wp eval-file seed.php || exit 2
[ -f header_setup.php ] && { wp eval-file header_setup.php > /dev/null || exit 2; }
fails=0; total=0
for t in *_test.php; do
	total=$((total + 1)); out="$(wp eval-file "$t" 2>&1)"; rc=$?
	if [ $rc -ne 0 ] || grep -qE '^(FAIL|not ok)|Fatal error|Uncaught' <<<"$out" || ! grep -q '^ok' <<<"$out"; then
		fails=$((fails + 1)); echo "FAIL  $t"; grep -vE '^ok' <<<"$out" | head -8 | sed 's/^/        /'
	else
		echo "ok    $t ($(grep -cE '^ok' <<<"$out") checks)"
	fi
done
echo "----"; echo "$((total - fails)) of $total test files passed"
exit $((fails > 0))
