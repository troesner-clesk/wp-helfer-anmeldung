#!/usr/bin/env bash
# Baut dist/tdot-helfer.zip zum Hochladen unter Plugins > Plugin hinzufügen > Plugin hochladen.
set -euo pipefail

cd "$(dirname "$0")/.."

main=tdot-helfer/tdot-helfer.php
version_header=$(sed -n 's/^ \* Version: *//p' "$main")
version_const=$(sed -n "s/^define( 'TDOT_VERSION', '\(.*\)' );$/\1/p" "$main")
version_block=$(sed -n 's/^[[:space:]]*"version": "\(.*\)",$/\1/p' tdot-helfer/blocks/helfer/block.json)

if [ -z "$version_header" ] || [ "$version_header" != "$version_const" ] || [ "$version_header" != "$version_block" ]; then
	echo "Versionen passen nicht: Header '$version_header', Konstante '$version_const', block.json '$version_block'" >&2
	exit 1
fi

if command -v php >/dev/null 2>&1; then
	while IFS= read -r file; do
		php -l "$file" >/dev/null
	done < <(find tdot-helfer -name '*.php')
fi

mkdir -p dist
rm -f dist/tdot-helfer.zip
cp LICENSE tdot-helfer/LICENSE
trap 'rm -f tdot-helfer/LICENSE' EXIT
zip -rqX dist/tdot-helfer.zip tdot-helfer -x '*.DS_Store'
echo "dist/tdot-helfer.zip gebaut (Version $version_header)"
