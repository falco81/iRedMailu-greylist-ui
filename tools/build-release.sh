#!/bin/bash
# Builds and signs a release into release/.
#
#   1. set APP_VERSION in index.php and VERSION= in README.md, add the version to CHANGELOG.md
#   2. bash tools/build-release.sh /path/outside/the/repository/release-private.pem
#   3. commit and push index.php, README.md, CHANGELOG.md and release/
#
# The private key must stay outside the repository; the script refuses to run otherwise.
set -euo pipefail
umask 022
export LC_ALL=C
NAME=iRedMailu-greylist-ui
ROOT=$(cd "$(dirname "$0")/.." && pwd -P)
FILES="index.php mail.php backup.php backup.js greylist.tmpl install.sh uninstall.sh greylist-ui-update greylist-ui-maillog greylist-ui-backup release.pub systemd/greylist-ui-update.path systemd/greylist-ui-update.service systemd/greylist-ui-maillog.service systemd/greylist-ui-backup.service README.md CHANGELOG.md LICENSE.md"
die() { echo "ERROR: $*" >&2; exit 1; }

case "${1:-}" in -h|--help|"") sed -n '2,8s/^# \{0,1\}//p' "$0"; exit 0 ;; esac
KEY=$(realpath -e "$1") || die "no such key: $1"
case "$KEY" in "$ROOT"/*) die "the private key is inside the repository, move it elsewhere" ;; esac
cd "$ROOT"
openssl pkey -in "$KEY" -pubout | cmp -s - release.pub || die "the private key does not belong to release.pub"
if grep -rIlE -e '-----BEGIN ([A-Z]+ )*PRIVATE KEY-----' --exclude-dir=.git .; then die "a private key is in the repository"; fi

V=$(sed -n "s/^const APP_VERSION = '\([0-9]*\.[0-9]*\.[0-9]*\)';.*/\1/p" index.php)
[ -n "$V" ] || die "no valid APP_VERSION in index.php"
PKG="$NAME-$V.tar.gz"
[ ! -e "release/$PKG" ] || die "release/$PKG already exists, every change needs a new version"
grep -q "^VERSION=$V\$" README.md || die "README.md does not mention VERSION=$V"
DATE=$(sed -n "s/^## $V - \([0-9]\{4\}-[0-9][0-9]-[0-9][0-9]\)\$/\1/p" CHANGELOG.md)
[ -n "$DATE" ] || die "CHANGELOG.md has no heading \"## $V - YYYY-MM-DD\""
for f in index.php mail.php backup.php; do php -l "$f" >/dev/null || die "$f has a syntax error"; done
for f in greylist-ui-maillog greylist-ui-backup; do python3 -c 'import ast, sys; ast.parse(open(sys.argv[1]).read())' "$f" || die "$f has a syntax error"; done
for f in install.sh uninstall.sh greylist-ui-update; do bash -n "$f"; done

WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT
sign() { openssl dgst -sha256 -sign "$KEY" -out "$1.sig" "$1" && openssl dgst -sha256 -verify release.pub -signature "$1.sig" "$1" >/dev/null; }

D="$WORK/$NAME-$V"
for f in $FILES; do
    case "$f" in *.sh|greylist-ui-update|greylist-ui-maillog|greylist-ui-backup) m=0755 ;; *) m=0644 ;; esac
    install -D -m $m "$f" "$D/$f"
done
# shellcheck disable=SC2086
(cd "$D" && sha256sum $FILES > SHA256SUMS)
sign "$D/SHA256SUMS"
mkdir -p release
tar -C "$WORK" --sort=name --owner=0 --group=0 --numeric-owner --mtime="$DATE UTC" -cf - "$NAME-$V" | gzip -9n > "$WORK/$PKG"
sign "$WORK/$PKG"

python3 -I - "$V" "$DATE" "$WORK/$PKG" CHANGELOG.md release/index.json > "$WORK/index.json" <<'PY'
import hashlib, json, os, re, sys
version, date, pkg, changelog, old = sys.argv[1:]
notes, inside = [], False
for line in open(changelog, encoding="utf-8"):
    line = line.rstrip()
    if line.startswith("## "):
        inside = line.startswith("## %s - " % version)
    elif inside and line.startswith("- "):
        notes.append(re.sub(r"[`*]", "", line[2:]))
    elif inside and line.startswith("  ") and notes:
        notes[-1] += " " + re.sub(r"[`*]", "", line.strip())
releases = json.load(open(old, encoding="utf-8"))["releases"] if os.path.exists(old) else []
releases = [r for r in releases if r["version"] != version]
data = open(pkg, "rb").read()
releases.append({"version": version, "date": date, "file": os.path.basename(pkg), "size": len(data),
                 "sha256": hashlib.sha256(data).hexdigest(), "notes": notes})
releases.sort(key=lambda r: [int(x) for x in r["version"].split(".")], reverse=True)
print(json.dumps({"name": "iRedMailu-greylist-ui", "releases": releases}, indent=2, ensure_ascii=False))
PY
sign "$WORK/index.json"
install -m 0644 "$WORK/$PKG" "$WORK/$PKG.sig" "$WORK/index.json" "$WORK/index.json.sig" release/
echo "Built and signed release/$PKG"
