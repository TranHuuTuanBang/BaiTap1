#!/usr/bin/env bash
# Fetch the exact WordPress core and base plugins used by RIFT.
set -euo pipefail
repo='https://github.com/nDoubleH174/rift-wordpress-woocommerce.git'
revision='a4fc6f82511087c46f8f1cdf6196fbd9c4be2db4'
target="${1:?Use: bash tools/get-wordpress-base.sh NEW_DIRECTORY}"
if [[ -e "$target" ]]; then
  printf 'Use a new directory. Existing path skipped: %s\n' "$target" >&2
  exit 1
fi
scratch="$(mktemp -d)"
trap 'rm -rf "$scratch"' EXIT
git -C "$scratch" init --quiet
git -C "$scratch" fetch --depth=1 "$repo" "$revision"
git -C "$scratch" checkout --quiet --detach FETCH_HEAD
mkdir -p "$target"
cp -a "$scratch/wordpress/." "$target/"
printf 'WordPress base copied to %s\n' "$target"
printf 'Restore the private database and wp-content separately, then install the Mint theme. See README.md.\n'
