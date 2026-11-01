#!/usr/bin/env bash
# Deploy the website to a cPanel document root.
#   ./deploy.sh            -> staging    (ampon.techdavez.com)
#   ./deploy.sh production -> ampon.org  (Tecspectra hosting, SSH alias "tecspectra"; override with PROD_TARGET)
set -euo pipefail
cd "$(dirname "$0")"

case "${1:-staging}" in
  staging)    TARGET="techdavez:ampon.techdavez.com/" ;;
  production) TARGET="${PROD_TARGET:-tecspectra:ampon.org/}" ;;
  *) echo "Usage: $0 [staging|production]"; exit 1 ;;
esac
SSH_HOST=${TARGET%%:*}
DOCROOT=${TARGET#*:}
DOCROOT=${DOCROOT%/}

# Production: back up the live files and database first (outside the web root, last 5 kept).
if [ "${1:-staging}" = production ]; then
  ssh "$SSH_HOST" DOCROOT="$DOCROOT" bash -s <<'REMOTE'
set -euo pipefail
umask 077
D=~/backups/ampon.org-$(date +%Y%m%d-%H%M%S)-predeploy
mkdir -p "$D"
tar -czf "$D/files.tar.gz" -C ~ "$DOCROOT"
if [ -f ~/"$DOCROOT/includes/config.local.php" ]; then
  CNF=$(mktemp); trap 'rm -f "$CNF"' EXIT
  php -r 'require $argv[1]; echo "[client]\nuser=".DB_USER."\npassword=\"".addcslashes(DB_PASS, "\"\\")."\"\nhost=".DB_HOST."\n";' ~/"$DOCROOT/includes/config.local.php" > "$CNF"
  mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --triggers "$(php -r 'require $argv[1]; echo DB_NAME;' ~/"$DOCROOT/includes/config.local.php")" 2>/dev/null | gzip > "$D/database.sql.gz"
fi
(cd "$D" && sha256sum * > SHA256SUMS)
ls -1dt ~/backups/ampon.org-*-predeploy | tail -n +6 | xargs -r rm -rf
echo "Backup: $D"
REMOTE
fi

# No --delete: the production document root also holds the member portal
# (signin.php, register.php, blog.php, forms/, …), which must be left in place.
# Never ship local secrets or local test uploads; the server keeps its own.
rsync -avz --exclude '.DS_Store' --exclude 'includes/config.local.php' --exclude '_qa.html' \
  --include 'uploads/' --include 'uploads/.htaccess' --exclude 'uploads/**' \
  public/ "$TARGET"

# Apply any new database updates (safe to repeat).
HOST=$([ "${1:-staging}" = production ] && echo ampon.org || echo ampon.techdavez.com)
ssh "$SSH_HOST" "php ~/$DOCROOT/database/migrate.php $HOST"
echo "Deployed to $TARGET"
