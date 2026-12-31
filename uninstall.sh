#!/bin/bash
# Removes iRedMailu-greylist-ui, the mail history it collected and the settings of backups. Greylisting settings in the
# iredapd database and backups that were already made are kept.
set -euo pipefail
SITE=/etc/nginx/sites-available/00-default-ssl.conf
case "${1:-}" in
    "") ;;
    -h|--help) echo "Usage: bash uninstall.sh   removes iRedMailu-greylist-ui, greylisting settings are kept"; exit 0 ;;
    *) echo "Unknown option: $1" >&2; exit 2 ;;
esac
[ "$(id -u)" = 0 ] || { echo "ERROR: run as root" >&2; exit 1; }
systemctl disable --now greylist-ui-update.path greylist-ui-maillog.service greylist-ui-backup.service 2>/dev/null || true
rm -f /etc/systemd/system/greylist-ui-update.path /etc/systemd/system/greylist-ui-update.service /usr/local/sbin/greylist-ui-update \
      /etc/systemd/system/greylist-ui-maillog.service /usr/local/sbin/greylist-ui-maillog \
      /etc/systemd/system/greylist-ui-backup.service /usr/local/sbin/greylist-ui-backup
systemctl daemon-reload
sed -i '\#templates/greylist.tmpl#d' "$SITE"
nginx -t && systemctl reload nginx
rm -rf /opt/www/greylist /etc/greylist-ui /etc/nginx/templates/greylist.tmpl /etc/nginx/greylist.users \
       /var/lib/greylist-ui /var/lib/greylist-ui-update /var/lib/greylist-ui-backup /etc/nginx/greylist-allow.conf
mysql -e "DROP USER IF EXISTS 'greylistui'@'localhost'; DROP USER IF EXISTS 'greylistuilog'@'localhost'; DROP DATABASE IF EXISTS greylistui"
echo "Removed. Backups in their places were kept, for example /var/backups/iRedMail."
