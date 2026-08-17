#!/usr/bin/env bash
#
# Featured Voices - local development setup.
#
# Downloads WordPress core into ./wordpress (not committed to git), points
# its content directory at the repo's ./wp-content (the custom plugin +
# theme actually tracked in git), creates the local database, installs
# WordPress, activates the Featured Voices plugin and theme, and imports the
# Profile & Article Master seed content as Draft submissions.
#
# Requirements: php-cli (8.0+), mariadb/mysql server + client, wp-cli
# (https://wp-cli.org), curl.
#
# Usage:
#   bash bin/setup.sh
#
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WP_DIR="$ROOT_DIR/wordpress"
CONTENT_DIR="$ROOT_DIR/wp-content"

DB_NAME="${FV_DB_NAME:-featuredvoices}"
DB_USER="${FV_DB_USER:-fvuser}"
DB_PASS="${FV_DB_PASS:-FvLocalDev2026!}"
DB_HOST="${FV_DB_HOST:-localhost}"

SITE_URL="${FV_SITE_URL:-http://localhost:8080}"
SITE_TITLE="${FV_SITE_TITLE:-Featured Voices}"

ADMIN_USER="${FV_ADMIN_USER:-admin}"
ADMIN_PASS="${FV_ADMIN_PASS:-FV-Dev-2026!ChangeMe}"
ADMIN_EMAIL="${FV_ADMIN_EMAIL:-admin@featuredvoices.local}"

command -v wp >/dev/null 2>&1 || { echo "wp-cli is required. See https://wp-cli.org/#installing"; exit 1; }
command -v php >/dev/null 2>&1 || { echo "PHP CLI is required."; exit 1; }

echo "==> Creating database (requires a reachable MySQL/MariaDB server)"
mysql -h "$DB_HOST" -u root -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>/dev/null || \
  sudo mariadb -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS'; GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost'; FLUSH PRIVILEGES;"

if [ ! -d "$WP_DIR" ]; then
  echo "==> Downloading WordPress core into $WP_DIR"
  wp core download --path="$WP_DIR" --allow-root
fi

if [ ! -f "$WP_DIR/wp-config.php" ]; then
  echo "==> Writing wp-config.php (content dir points at the repo's wp-content)"
  rm -rf "$WP_DIR/wp-content"
  wp config create \
    --path="$WP_DIR" \
    --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbhost="$DB_HOST" \
    --allow-root \
    --extra-php <<PHP
define('WP_CONTENT_DIR', '$CONTENT_DIR');
define('WP_CONTENT_URL', '$SITE_URL/wp-content');
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
// Configure a real AI provider later from Admin > Featured Voices > Settings,
// or via these constants. The plugin works fully with zero AI credentials
// using its built-in offline rules engine.
define('FV_AI_PROVIDER', getenv('FV_AI_PROVIDER') ?: 'mock');
define('FV_AI_API_KEY', getenv('FV_AI_API_KEY') ?: '');
PHP
fi

if ! wp core is-installed --path="$WP_DIR" --allow-root >/dev/null 2>&1; then
  echo "==> Installing WordPress"
  wp core install --path="$WP_DIR" --allow-root \
    --url="$SITE_URL" --title="$SITE_TITLE" \
    --admin_user="$ADMIN_USER" --admin_password="$ADMIN_PASS" --admin_email="$ADMIN_EMAIL" \
    --skip-email
fi

echo "==> Pretty permalinks"
wp rewrite structure '/%postname%/' --path="$WP_DIR" --allow-root
wp rewrite flush --path="$WP_DIR" --allow-root

echo "==> Activating Featured Voices plugin + theme"
wp plugin activate featured-voices-core --path="$WP_DIR" --allow-root
wp theme activate featured-voices --path="$WP_DIR" --allow-root
wp rewrite flush --path="$WP_DIR" --allow-root

echo "==> Importing Profile & Article Master seed content (as Draft submissions)"
wp fv seed --path="$WP_DIR" --allow-root

cat <<EOF

Featured Voices local build is ready.

  Public site:  $SITE_URL
  Admin URL:    $SITE_URL/wp-admin/
  Admin login:  $ADMIN_USER / $ADMIN_PASS
  Admin email:  $ADMIN_EMAIL

11 seed profiles were imported as Submissions awaiting review in
Featured Voices > Final Approval. Nothing is published until an admin
approves it there. See docs/HANDOFF.md for full details.

Serve the site with Apache/PHP-FPM pointed at $WP_DIR (recommended - see
docs/HANDOFF.md), or for a quick check: wp server --path="$WP_DIR" --host=0.0.0.0 --port=8080
EOF
