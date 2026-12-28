#!/usr/bin/env bash
# Baut dist/wp-helfer-anmeldung.zip zum Hochladen unter Plugins > Plugin hinzufügen > Plugin hochladen.
set -euo pipefail

cd "$(dirname "$0")/.."

main=wp-helfer-anmeldung/wp-helfer-anmeldung.php
version_header=$(sed -n 's/^ \* Version: *//p' "$main")
version_const=$(sed -n "s/^define( 'HELFER_ANMELDUNG_VERSION', '\(.*\)' );$/\1/p" "$main")
version_block=$(sed -n 's/^[[:space:]]*"version": "\(.*\)",$/\1/p' wp-helfer-anmeldung/blocks/formular/block.json)

if [ -z "$version_header" ] || [ "$version_header" != "$version_const" ] || [ "$version_header" != "$version_block" ]; then
	echo "Versionen passen nicht: Header '$version_header', Konstante '$version_const', block.json '$version_block'" >&2
	exit 1
fi

if command -v php >/dev/null 2>&1; then
	while IFS= read -r file; do
		php -l "$file" >/dev/null
	done < <(find wp-helfer-anmeldung -name '*.php')
fi

mkdir -p dist
rm -f dist/wp-helfer-anmeldung.zip
cp LICENSE wp-helfer-anmeldung/LICENSE
trap 'rm -f wp-helfer-anmeldung/LICENSE' EXIT
zip -rqX dist/wp-helfer-anmeldung.zip wp-helfer-anmeldung -x '*.DS_Store'
echo "dist/wp-helfer-anmeldung.zip gebaut (Version $version_header)"
