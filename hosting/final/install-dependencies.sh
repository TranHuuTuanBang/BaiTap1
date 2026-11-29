#!/usr/bin/env bash
set -euo pipefail
# Run from the WordPress directory after importing the empty RIFT database and copying wp-content.
rift_dependency_file="$(cd "$(dirname "$0")" && pwd)/dependencies.txt"
while IFS='|' read -r kind name version; do
  kind="${kind// /}"
  name="${name// /}"
  version="${version// /}"
  case "$kind" in
    theme) wp theme install "$name" --version="$version" --skip-plugins --skip-themes ;;
    plugin) wp plugin install "$name" --version="$version" --skip-plugins --skip-themes ;;
  esac
done < "$rift_dependency_file"
wp plugin activate woocommerce popup-maker atum-stock-manager-for-woocommerce woocommerce-pdf-invoices-packing-slips seo-by-rank-math rift-ops --skip-themes
wp theme activate rift
