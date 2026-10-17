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
# Never ship local secrets or local test uploads; the server keeps its own.
rsync -avz --exclude '.DS_Store' --exclude 'includes/config.local.php' --exclude '_qa.html' \
  --include 'uploads/' --include 'uploads/.htaccess' --exclude 'uploads/**' \
  public/ "$TARGET"

# Apply any new database updates (safe to repeat).
HOST=$([ "${1:-staging}" = production ] && echo ampon.org || echo ampon.techdavez.com)
DOCROOT=${TARGET#*:}
ssh "${TARGET%%:*}" "php ~/${DOCROOT%/}/database/migrate.php $HOST"
echo "Deployed to $TARGET"
