#!/usr/bin/env bash

set -euo pipefail

archive_path="${1:?Usage: bash .github/scripts/package-hostinger.sh PATH.tar.gz [GIT_REF]}"
source_ref="${2:-HEAD}"

if [[ ! -s public/build/manifest.json ]]; then
    printf '%s\n' 'Run npm ci and npm run build before packaging.' >&2
    exit 1
fi

source_tree="$(git rev-parse --verify --end-of-options "${source_ref}^{tree}")"
temp_root="$(cd -- "${TMPDIR:-/tmp}" && pwd -P)"
package_dir="$(realpath -- "$(mktemp -d "$temp_root/todolist-release.XXXXXXXX")")"
[[ "$package_dir" == "$temp_root"/todolist-release.* ]]
trap 'rm -rf -- "$package_dir"' EXIT

git archive --format=tar "$source_tree" -- \
    .env.example app artisan bootstrap/app.php bootstrap/providers.php composer.json composer.lock config \
    database/factories database/migrations database/seeders public resources routes |
    tar -xf - -C "$package_dir"

cp -R public/build "$package_dir/public/"
mkdir -p "$package_dir/bootstrap/cache" "$package_dir/storage/app/"{private,public} \
    "$package_dir/storage/framework/"{cache/data,cache/locks,sessions,views} "$package_dir/storage/logs"

composer --working-dir="$package_dir" install --no-dev --prefer-dist --optimize-autoloader --no-scripts --no-interaction --no-progress
composer --working-dir="$package_dir" check-platform-reqs --no-dev

tar -czf - -C "$package_dir" . > "$archive_path"
