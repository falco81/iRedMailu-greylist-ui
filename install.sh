#!/bin/bash
# Installs or updates iRedAPD Greylisting UI on iRedMail 1.8 (RHEL/AlmaLinux/Rocky 9, Nginx, MariaDB).
# Run as root from the directory that contains index.php and greylist.tmpl.
#
#   bash install.sh                                   install or update
#   ALLOW="192.168.1.0/24 2001:db8:1::/64" bash install.sh   set the networks allowed to open the UI
#
# Without ALLOW, an existing allow list is kept; a new install allows the private IPv4 ranges only.
#
set -euo pipefail
umask 022
TU=$(cd "$(dirname "$0")" && pwd)
ALLOW_DEFAULT="10.0.0.0/8 172.16.0.0/12 192.168.0.0/16"
WEB=/opt/www/greylist
CONF=/etc/greylist-ui/config.php
SITE=/etc/nginx/sites-available/00-default-ssl.conf
die() { echo "ERROR: $*" >&2; exit 1; }

[ "$(id -u)" = 0 ] || die "run as root"
for f in index.php greylist.tmpl; do [ -f "$TU/$f" ] || die "missing $f"; done
[ -f "$SITE" ] || die "missing $SITE - is this iRedMail with Nginx?"
mysql -e 'SELECT 1 FROM iredapd.greylisting LIMIT 1' >/dev/null || die "cannot access the iredapd database (check /root/.my.cnf)"
php -m | grep -qi pdo_mysql || die "PHP is missing the pdo_mysql extension"

PHPUSER=$(awk -F' *= *' '/^user *=/{print $2; exit}' /etc/php-fpm.d/www.conf)
[ -n "$PHPUSER" ] && id "$PHPUSER" >/dev/null || die "cannot detect the php-fpm user from /etc/php-fpm.d/www.conf"
echo "php-fpm runs as: $PHPUSER"

# 1. database user with the minimum privileges
mkdir -p /etc/greylist-ui
if [ ! -f "$CONF" ]; then
    PASS=$(openssl rand -hex 24)
    mysql <<SQL
CREATE USER IF NOT EXISTS 'greylistui'@'localhost' IDENTIFIED BY '$PASS';
ALTER USER 'greylistui'@'localhost' IDENTIFIED BY '$PASS';
SQL
    cat > "$CONF" <<PHPC
<?php
return [
    'db_host' => 'localhost',
    'db_name' => 'iredapd',
    'db_user' => 'greylistui',
    'db_pass' => '$PASS',
    'secret'  => '$(openssl rand -hex 32)',
    'vmail_db'  => 'vmail',
    'state_dir' => '/var/lib/greylist-ui',
];
PHPC
fi
grep -q "'secret'" "$CONF" || sed -i "s|^];|    'secret'  => '$(openssl rand -hex 32)',\n];|" "$CONF"
grep -q "'vmail_db'" "$CONF" || sed -i "s|^];|    'vmail_db'  => 'vmail',\n    'state_dir' => '/var/lib/greylist-ui',\n];|" "$CONF"
mysql <<'SQL'
GRANT SELECT, INSERT, UPDATE, DELETE ON iredapd.greylisting TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON iredapd.greylisting_whitelists TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, DELETE ON iredapd.greylisting_whitelist_domains TO 'greylistui'@'localhost';
GRANT SELECT, DELETE ON iredapd.greylisting_whitelist_domain_spf TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON iredapd.wblist_rdns TO 'greylistui'@'localhost';
GRANT SELECT, UPDATE ON iredapd.greylisting_tracking TO 'greylistui'@'localhost';
GRANT SELECT (username, password, active) ON vmail.admin TO 'greylistui'@'localhost';
GRANT SELECT (username, password, active, isglobaladmin) ON vmail.mailbox TO 'greylistui'@'localhost';
GRANT SELECT (username, domain, active) ON vmail.domain_admins TO 'greylistui'@'localhost';
FLUSH PRIVILEGES;
SQL
chown root:"$PHPUSER" /etc/greylist-ui "$CONF"
chmod 0750 /etc/greylist-ui
chmod 0640 "$CONF"

# 2. application
install -d -o root -g root -m 0755 "$WEB"
install -o root -g root -m 0644 "$TU/index.php" "$WEB/index.php"

# 3. state directory for login throttling (sign-in uses iRedAdmin accounts)
install -d -o "$PHPUSER" -g "$PHPUSER" -m 0700 /var/lib/greylist-ui
rm -f /etc/nginx/greylist.users

# 4. allowed networks
if [ -n "${ALLOW:-}" ] || [ ! -s /etc/nginx/greylist-allow.conf ]; then
    : > /etc/nginx/greylist-allow.conf
    for n in 127.0.0.1 ::1 ${ALLOW:-$ALLOW_DEFAULT}; do echo "allow $n;" >> /etc/nginx/greylist-allow.conf; done
fi

# 5. Nginx
install -o root -g root -m 0644 "$TU/greylist.tmpl" /etc/nginx/templates/greylist.tmpl
BACKUP=""
if ! grep -q 'templates/greylist.tmpl' "$SITE"; then
    BACKUP="$SITE.before-greylist-ui"
    cp -a "$SITE" "$BACKUP"
    sed -i '0,/^\s*include .*templates\/php-catchall.tmpl;/s##    include /etc/nginx/templates/greylist.tmpl;\n&#' "$SITE"
    grep -q 'templates/greylist.tmpl' "$SITE" || { cp -a "$BACKUP" "$SITE"; die "no php-catchall.tmpl include found in $SITE"; }
fi
if ! nginx -t; then
    [ -z "$BACKUP" ] || cp -a "$BACKUP" "$SITE"
    die "nginx -t failed, the previous configuration was restored"
fi
systemctl reload nginx

echo
echo "DONE: https://$(hostname -f)/greylist/"
echo "Allowed networks: $(tr '\n' ' ' < /etc/nginx/greylist-allow.conf)"
