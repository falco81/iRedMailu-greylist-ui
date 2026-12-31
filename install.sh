#!/bin/bash
# Installs or upgrades iRedMailu-greylist-ui on iRedMail 1.8 (RHEL/AlmaLinux/Rocky 9, Nginx, MariaDB).
# Run "bash install.sh --help" for the options.
set -euo pipefail
umask 022
TU=$(cd "$(dirname "$0")" && pwd)
export HOME=${HOME:-/root}
ALLOW_DEFAULT="10.0.0.0/8 172.16.0.0/12 192.168.0.0/16"
WEB=/opt/www/greylist
CONF=/etc/greylist-ui/config.php
SITE=/etc/nginx/sites-available/00-default-ssl.conf
STATE=/var/lib/greylist-ui
OUT=/var/lib/greylist-ui-update
LOGCONF=/etc/greylist-ui/maillog.cnf
FILES="index.php mail.php backup.php backup.js greylist.tmpl greylist-ui-update greylist-ui-maillog greylist-ui-backup release.pub systemd/greylist-ui-update.path systemd/greylist-ui-update.service systemd/greylist-ui-maillog.service systemd/greylist-ui-backup.service"
MODE=install

usage() {
    cat <<USAGE
iRedMailu-greylist-ui installer, version $(version_of "$TU/index.php")

Usage:
  bash install.sh              install (safe to run again, for example after an iRedMail upgrade)
  bash install.sh --upgrade    offline upgrade of an existing installation to this package
  bash install.sh --help       show this help

Environment:
  ALLOW="192.168.1.0/24 2001:db8:1::/64"
      Networks allowed to open the UI. Without it the current list is kept; a new installation
      allows the private IPv4 ranges only.

The installer does not check the release signature and it installs the release key from this
package, so it also works after the release keys were replaced. Online updates from the web
interface or from "greylist-ui-update" always require a valid signature.
USAGE
}
die() { echo "ERROR: $*" >&2; exit 1; }
version_of() {
    local v=""
    [ ! -f "$1" ] || v=$(sed -n "s/^const APP_VERSION = '\([0-9.]*\)';.*/\1/p" "$1" | head -n1)
    echo "${v:-unknown}"
}

for a in "$@"; do
    case "$a" in
        --upgrade) MODE=upgrade ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $a" >&2; usage >&2; exit 2 ;;
    esac
done

[ "$(id -u)" = 0 ] || die "run as root"
for f in $FILES; do [ -f "$TU/$f" ] || die "missing $f"; done
if [ "$MODE" = upgrade ] && { [ ! -f "$CONF" ] || [ ! -f "$WEB/index.php" ]; }; then
    die "no existing installation found, run install.sh without --upgrade"
fi
[ -f "$SITE" ] || die "missing $SITE - is this iRedMail with Nginx?"
command -v curl >/dev/null || die "missing curl"
mysql -e 'SELECT 1 FROM iredapd.greylisting LIMIT 1' >/dev/null || die "cannot access the iredapd database (check /root/.my.cnf)"
php -m | grep -i pdo_mysql >/dev/null || die "PHP is missing the pdo_mysql extension"
for f in index.php mail.php backup.php; do php -l "$TU/$f" >/dev/null || die "$f is damaged"; done
python3 -c 'import pymysql' || die "Python is missing the pymysql module (package python3-PyMySQL)"
openssl pkey -pubin -in "$TU/release.pub" -noout || die "release.pub is damaged"

PHPUSER=$(awk -F' *= *' '/^user *=/{print $2; exit}' /etc/php-fpm.d/www.conf)
[ -n "$PHPUSER" ] && id "$PHPUSER" >/dev/null || die "cannot detect the php-fpm user from /etc/php-fpm.d/www.conf"
PHPGROUP=$(id -gn "$PHPUSER")
echo "php-fpm runs as: $PHPUSER"
OLD=none
[ ! -f "$WEB/index.php" ] || OLD=$(version_of "$WEB/index.php")
NEW=$(version_of "$TU/index.php")
echo "Installed version: $OLD, this package: $NEW"

# Every replaced file is saved first; if any later step fails, all of them are put back.
SAVED=$(mktemp -d)
CHANGED=()
finish() {
    local rc=$? i
    trap - EXIT
    if [ $rc -ne 0 ] && [ ${#CHANGED[@]} -gt 0 ]; then
        echo "Installation failed, restoring the previous files" >&2
        for i in "${!CHANGED[@]}"; do
            if [ -e "$SAVED/$i" ]; then cp -a --remove-destination "$SAVED/$i" "${CHANGED[$i]}"; else rm -f "${CHANGED[$i]}"; fi
        done
        systemctl daemon-reload || true
        for i in greylist-ui-maillog greylist-ui-backup; do
            if [ -f "/etc/systemd/system/$i.service" ]; then systemctl restart "$i.service" || true; fi
        done
        if nginx -t 2>/dev/null; then systemctl reload nginx || true; fi
    fi
    rm -rf "$SAVED"
    exit $rc
}
trap finish EXIT
save() {
    local i
    for i in "${CHANGED[@]}"; do [ "$i" != "$1" ] || return 0; done
    [ ! -e "$1" ] || cp -a "$1" "$SAVED/${#CHANGED[@]}"
    CHANGED+=("$1")
}
put() { # MODE SOURCE TARGET
    save "$3"
    install -o root -g root -m "$1" "$TU/$2" "$3"
}

# 1. database user with the minimum privileges
mkdir -p /etc/greylist-ui
if [ ! -f "$CONF" ]; then
    PASS=$(openssl rand -hex 24)
    mysql <<SQL
CREATE USER IF NOT EXISTS 'greylistui'@'localhost' IDENTIFIED BY '$PASS';
ALTER USER 'greylistui'@'localhost' IDENTIFIED BY '$PASS';
SQL
    (umask 077; cat > "$CONF" <<PHPC
<?php
return [
    'db_host' => 'localhost',
    'db_name' => 'iredapd',
    'db_user' => 'greylistui',
    'db_pass' => '$PASS',
    'secret'  => '$(openssl rand -hex 32)',
    'vmail_db'  => 'vmail',
    'state_dir' => '$STATE',
];
PHPC
    )
fi
grep -q "'secret'" "$CONF" || sed -i "s|^];|    'secret'  => '$(openssl rand -hex 32)',\n];|" "$CONF"
grep -q "'vmail_db'" "$CONF" || sed -i "s|^];|    'vmail_db'  => 'vmail',\n    'state_dir' => '$STATE',\n];|" "$CONF"
mysql <<'SQL'
GRANT SELECT, INSERT, UPDATE, DELETE ON iredapd.greylisting TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON iredapd.greylisting_whitelists TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, DELETE ON iredapd.greylisting_whitelist_domains TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, DELETE ON iredapd.greylisting_whitelist_domain_spf TO 'greylistui'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON iredapd.wblist_rdns TO 'greylistui'@'localhost';
GRANT SELECT, UPDATE, DELETE ON iredapd.greylisting_tracking TO 'greylistui'@'localhost';
GRANT SELECT (username, password, active) ON vmail.admin TO 'greylistui'@'localhost';
GRANT SELECT (username, password, active, isglobaladmin) ON vmail.mailbox TO 'greylistui'@'localhost';
GRANT SELECT (username, domain, active) ON vmail.domain_admins TO 'greylistui'@'localhost';
CREATE DATABASE IF NOT EXISTS greylistui CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
GRANT SELECT ON greylistui.* TO 'greylistui'@'localhost';
FLUSH PRIVILEGES;
SQL
# The mail log indexer has its own database user. Its password is readable by root only.
if [ ! -f "$LOGCONF" ]; then
    PASS=$(openssl rand -hex 24)
    mysql <<SQL
CREATE USER IF NOT EXISTS 'greylistuilog'@'localhost' IDENTIFIED BY '$PASS';
ALTER USER 'greylistuilog'@'localhost' IDENTIFIED BY '$PASS';
SQL
    (umask 077; cat > "$LOGCONF" <<CNF
[client]
host = localhost
socket = $(mysql -N -B -e 'SELECT @@socket')
user = greylistuilog
password = $PASS
CNF
    )
fi
mysql <<'SQL'
GRANT ALL PRIVILEGES ON greylistui.* TO 'greylistuilog'@'localhost';
CREATE TABLE IF NOT EXISTS greylistui.queue_action (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, ts INT UNSIGNED NOT NULL, user VARCHAR(320) NOT NULL, action VARCHAR(12) NOT NULL,
  ids MEDIUMTEXT NOT NULL, state ENUM('new','running','done','error') NOT NULL DEFAULT 'new', affected INT NOT NULL DEFAULT 0, result MEDIUMTEXT NULL, KEY state (state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS greylistui.setting (name VARCHAR(40) NOT NULL PRIMARY KEY, value VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS greylistui.queue_cleared (mail_id BIGINT UNSIGNED NOT NULL PRIMARY KEY) ENGINE=InnoDB;
GRANT INSERT ON greylistui.queue_cleared TO 'greylistui'@'localhost';
GRANT INSERT (ts, user, action, ids) ON greylistui.queue_action TO 'greylistui'@'localhost';
GRANT INSERT, UPDATE ON greylistui.setting TO 'greylistui'@'localhost';
SQL
chown root:"$PHPGROUP" /etc/greylist-ui "$CONF"
chmod 0750 /etc/greylist-ui
chmod 0640 "$CONF"

# 2. directories: STATE is written by the web (login throttling, update requests),
#    OUT is written by the root updater only
install -d -o "$PHPUSER" -g "$PHPGROUP" -m 0700 "$STATE"
install -d -o root -g "$PHPGROUP" -m 0750 "$OUT"
rm -f /etc/nginx/greylist.users

# 3. application and updater
install -d -o root -g root -m 0755 "$WEB" /usr/local/sbin
put 0644 release.pub /etc/greylist-ui/release.pub
put 0755 greylist-ui-update /usr/local/sbin/greylist-ui-update
put 0644 systemd/greylist-ui-update.path /etc/systemd/system/greylist-ui-update.path
put 0644 systemd/greylist-ui-update.service /etc/systemd/system/greylist-ui-update.service
put 0755 greylist-ui-maillog /usr/local/sbin/greylist-ui-maillog
put 0644 systemd/greylist-ui-maillog.service /etc/systemd/system/greylist-ui-maillog.service
put 0755 greylist-ui-backup /usr/local/sbin/greylist-ui-backup
put 0644 systemd/greylist-ui-backup.service /etc/systemd/system/greylist-ui-backup.service
put 0644 backup.js "$WEB/backup.js"
put 0644 backup.php "$WEB/backup.php"
put 0644 mail.php "$WEB/mail.php"
put 0644 index.php "$WEB/index.php"

# 4. allowed networks
if [ -n "${ALLOW:-}" ] || [ ! -s /etc/nginx/greylist-allow.conf ]; then
    save /etc/nginx/greylist-allow.conf
    for n in 127.0.0.1 ::1 ${ALLOW:-$ALLOW_DEFAULT}; do echo "allow $n;"; done > /etc/nginx/greylist-allow.conf
fi

# 5. Nginx
put 0644 greylist.tmpl /etc/nginx/templates/greylist.tmpl
if ! grep -q 'templates/greylist.tmpl' "$SITE"; then
    save "$SITE"
    cp -a "$SITE" "$SITE.before-greylist-ui"
    sed -i '0,/^\s*include .*templates\/php-catchall.tmpl;/s##    include /etc/nginx/templates/greylist.tmpl;\n&#' "$SITE"
    grep -q 'templates/greylist.tmpl' "$SITE" || die "no php-catchall.tmpl include found in $SITE"
fi
nginx -t || die "nginx -t failed"
systemctl reload nginx

# 6. programs for backups to other servers; everything else works without them
MISSING=()
command -v sftp >/dev/null || MISSING+=(openssh-clients)
command -v smbclient >/dev/null || MISSING+=(samba-client)
if [ ${#MISSING[@]} -gt 0 ]; then
    timeout 300 dnf -y -q install "${MISSING[@]}" </dev/null ||
        echo "WARNING: could not install ${MISSING[*]}; backups over SSH or to a Windows share need them: dnf install ${MISSING[*]}" >&2
fi

# 7. services: the updater starts only when the web asks for it, the others run all the time
systemctl daemon-reload
systemctl enable greylist-ui-update.path greylist-ui-maillog.service greylist-ui-backup.service
systemctl restart greylist-ui-update.path greylist-ui-maillog.service greylist-ui-backup.service

echo
echo "DONE: version $NEW, https://$(hostname -f 2>/dev/null || hostname)/greylist/"
echo "Allowed networks: $(tr '\n' ' ' < /etc/nginx/greylist-allow.conf)"
