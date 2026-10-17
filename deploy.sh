#!/usr/bin/env bash
# Deploy the website to a cPanel document root.
#   ./deploy.sh            -> staging  (ampon.techdavez.com)
#   ./deploy.sh production -> ampon.org (set PROD_TARGET first; see README)
set -euo pipefail
cd "$(dirname "$0")"

case "${1:-staging}" in
  staging)    TARGET="techdavez:ampon.techdavez.com/" ;;
  production) TARGET="${PROD_TARGET:?Set PROD_TARGET, e.g. user@host:public_html/}" ;;
  *) echo "Usage: $0 [staging|production]"; exit 1 ;;
esac

# No --delete: the production document root also holds the member portal
# (signin.php, register.php, blog.php, forms/, …), which must be left in place.
rsync -avz --exclude '.DS_Store' public/ "$TARGET"
echo "Deployed to $TARGET"
