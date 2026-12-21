#!/bin/bash
# Removes iRedAPD Greylisting UI. Greylisting settings in the iredapd database are kept.
set -euo pipefail
SITE=/etc/nginx/sites-available/00-default-ssl.conf
sed -i '\#templates/greylist.tmpl#d' "$SITE"
nginx -t && systemctl reload nginx
rm -rf /opt/www/greylist /etc/greylist-ui /etc/nginx/templates/greylist.tmpl /etc/nginx/greylist.users /var/lib/greylist-ui /etc/nginx/greylist-allow.conf
mysql -e "DROP USER IF EXISTS 'greylistui'@'localhost'"
echo "Removed."
