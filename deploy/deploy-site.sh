#!/bin/bash
# Server-side receiver for "Publish website" (GitHub Actions, .github/workflows/publish.yml).
# Installed as ~/deploy-site.sh and set as the forced command of the GitHub deploy key in
# ~/.ssh/authorized_keys (restrict,command=...), so that key can do nothing except this:
#   ssh ... "publish <requested-time>"  < website.tar.gz
set -euo pipefail
export LC_ALL=C   # same sort order for the file lists
D="$HOME/domains/desertvoyagerstourism.com"; P="$D/public_html"; APP="$D/dvt-app"
PRIV="$APP/storage/app/private"; MANIFEST="$PRIV/site-manifest.txt"

read -r CMD AT EXTRA <<< "${SSH_ORIGINAL_COMMAND:-}"
[ "${CMD:-}" = "publish" ] && [ -z "${EXTRA:-}" ] || { echo "Only 'publish' is allowed." >&2; exit 1; }
[[ -z "${AT:-}" || "$AT" =~ ^[0-9T:+.Z-]{10,40}$ ]] || { echo "Bad time." >&2; exit 1; }

WORK=$(mktemp -d "$PRIV/publish.XXXXXX"); trap 'rm -rf "$WORK"' EXIT
head -c 300000000 > "$WORK/site.tgz"                     # at most 300 MB
# Refuse absolute paths, "..", links and devices before extracting anything.
if tar -tvzf "$WORK/site.tgz" | awk '{print substr($1,1,1)}' | grep -qv '[-d]'; then echo "Links/special files not allowed." >&2; exit 1; fi
if tar -tzf "$WORK/site.tgz" | grep -qE '(^/|(^|/)\.\.(/|$))'; then echo "Unsafe path in upload." >&2; exit 1; fi
mkdir "$WORK/site"; tar -xzf "$WORK/site.tgz" -C "$WORK/site" --no-same-owner --no-same-permissions
S="$WORK/site"
[ -f "$S/index.html" ] && [ -f "$S/.htaccess" ] && [ -f "$S/404.html" ] && [ -d "$S/tours" ] || { echo "Upload incomplete, nothing changed." >&2; exit 1; }
rm -rf "$S/index.php" "$S/storage"                         # never replace Laravel's entry point or photo link

( cd "$S" && find . -type f | sed 's#^\./##' | sort ) > "$WORK/new.txt"
cp -a "$S/." "$P/"
# Remove pages that are no longer in the build (e.g. an unpublished tour), only ones this script uploaded before.
if [ -f "$MANIFEST" ]; then
  comm -23 "$MANIFEST" "$WORK/new.txt" | while IFS= read -r f; do
    case "$f" in index.php|storage/*|css/filament/*|js/filament/*|fonts/filament/*|"") continue;; esac
    rm -f -- "$P/$f"; rmdir -p --ignore-fail-on-non-empty -- "$(dirname -- "$P/$f")" 2>/dev/null || true
  done
fi
mv "$WORK/new.txt" "$MANIFEST"
cd "$APP" && php artisan site:published ${AT:+--at="$AT"} --no-ansi
echo "Website published: $(wc -l < "$MANIFEST") files."
