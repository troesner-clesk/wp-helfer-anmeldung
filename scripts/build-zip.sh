#!/usr/bin/env bash
# Baut dist/helferblock.zip zum Hochladen unter Plugins > Plugin hinzufügen > Plugin hochladen.
set -euo pipefail

cd "$(dirname "$0")/.."

main=helferblock/helferblock.php
version_header=$(sed -n 's/^ \* Version: *//p' "$main")
version_const=$(sed -n "s/^define( 'HELFERBLOCK_VERSION', '\(.*\)' );$/\1/p" "$main")
version_block=$(sed -n 's/^[[:space:]]*"version": "\(.*\)",$/\1/p' helferblock/blocks/anmeldung/block.json)

if [ -z "$version_header" ] || [ "$version_header" != "$version_const" ] || [ "$version_header" != "$version_block" ]; then
	echo "Versionen passen nicht: Header '$version_header', Konstante '$version_const', block.json '$version_block'" >&2
	exit 1
fi

if command -v php >/dev/null 2>&1; then
	while IFS= read -r file; do
		php -l "$file" >/dev/null
	done < <(find helferblock -name '*.php')
fi

mkdir -p dist
rm -f dist/helferblock.zip
cp LICENSE helferblock/LICENSE
trap 'rm -f helferblock/LICENSE' EXIT
zip -rqX dist/helferblock.zip helferblock -x '*.DS_Store'
echo "dist/helferblock.zip gebaut (Version $version_header)"
