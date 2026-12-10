#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
site="$(pwd)"
cd ..

version=3.10.0
checksum=fe1e7c23ba3329aa6f19ac3c807446159a431a195ec5d9163b0c281a15105207
mkdir -p "$site/.cache"
stage="$(mktemp -d "$site/.cache/build.XXXXXX")"
trap 'rm -rf "$stage"' EXIT

phar="$site/.cache/phpDocumentor-$version.phar"
if [[ ! -f "$phar" ]]; then
  curl --fail --location --silent --show-error --retry 3 \
    "https://github.com/phpDocumentor/phpDocumentor/releases/download/v$version/phpDocumentor.phar" -o "$stage/phpDocumentor.phar"
  printf '%s  %s\n' "$checksum" "$stage/phpDocumentor.phar" | sha256sum --check --status
  mv "$stage/phpDocumentor.phar" "$phar"
fi
printf '%s  %s\n' "$checksum" "$phar" | sha256sum --check

cp -R "$site/public" "$stage/dist"
mkdir -p "$stage/dist/assets/images" "$stage/phpdoc"
cp .wordpress-org/{icon-128x128.png,screenshot-1.png,screenshot-7.png} "$stage/dist/assets/images/"
php "$phar" run --config "$site/phpdoc.xml" --target "$stage/dist/docs/api" --cache-folder "$stage/phpdoc"
test -s "$stage/dist/docs/api/index.html"
node "$site/build-pages.mjs" "$stage/dist"

if [[ -d "$site/dist" ]]; then
  mv -T "$site/dist" "$stage/previous"
fi
mv -T "$stage/dist" "$site/dist"
