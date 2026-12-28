#!/usr/bin/env bash
# Runs ON THE SERVER, called by .github/workflows/deploy-{staging,production}.yml over SSH.
#   remote.sh deploy <release-id>   unpack upload/<id>.tar.gz, migrate, cache, switch `current`
#   remote.sh rollback              point `current` back at the release before the last deploy
#                                   (production, first release: put the old site back)
# MODE=staging (default): WEB_ROOT = ~/domains/<d>/public_html/staging, not indexed.
# MODE=production: WEB_ROOT = ~/domains/<d>/public_html. The first deploy finds the old site there and
#   stops unless CUTOVER=1; with it, the old public_html is MOVED (never deleted) to DEPLOY_PATH/old-site.
# Writes only inside DEPLOY_PATH and WEB_ROOT. Nothing else.
set -euo pipefail

: "${DEPLOY_PATH:?}" "${WEB_ROOT:?}" "${PHP_BIN:?}"
MODE="${MODE:-staging}"
CUTOVER="${CUTOVER:-0}"
DEPLOY_PATH="${DEPLOY_PATH%/}"
WEB_ROOT="${WEB_ROOT%/}"
fail() { echo "::error::$*" >&2; exit 1; }

# ---- guards: never touch production or anything outside staging ----------------
[[ "$DEPLOY_PATH" == "$HOME"/* ]]                  || fail "DEPLOY_PATH must be inside $HOME"
[[ "$DEPLOY_PATH" != *public_html* ]]              || fail "DEPLOY_PATH must be outside public_html"
[[ "$DEPLOY_PATH" != "$HOME/domains"* ]]           || fail "DEPLOY_PATH must be outside ~/domains"
case "$MODE" in
    staging)    [[ "$WEB_ROOT" == "$HOME"/domains/*/public_html/staging ]] || fail "WEB_ROOT must be ~/domains/<domain>/public_html/staging" ;;
    production) [[ "$WEB_ROOT" == "$HOME"/domains/*/public_html ]]         || fail "WEB_ROOT must be ~/domains/<domain>/public_html"
                [[ "$DEPLOY_PATH" != "$HOME/staging"* ]]                   || fail "production DEPLOY_PATH must not be the staging one" ;;
    *)          fail "MODE must be staging or production" ;;
esac
[[ -x "$PHP_BIN" ]]                                || fail "PHP_BIN $PHP_BIN not found"

cd "$DEPLOY_PATH"

switch_current() { # $1 = absolute release dir
    ln -sfn "$1" current.tmp && mv -Tf current.tmp current
}

if [[ "${1:-}" == "rollback" ]]; then
    prev="$(cat previous 2>/dev/null || true)"
    if [[ -z "$prev" && "$MODE" == production && -d old-site/public_html && -L "$WEB_ROOT" ]]; then
        # first production release failed: put the old site back where it was
        rm "$WEB_ROOT" && mv old-site/public_html "$WEB_ROOT"
        echo "Rolled back: old site restored at $WEB_ROOT"
        exit 0
    fi
    [[ -n "$prev" && -d "$prev" ]] || fail "no previous release to roll back to"
    switch_current "$prev"
    echo "Rolled back to $prev"
    exit 0
fi

[[ "${1:-}" == "deploy" && -n "${2:-}" ]] || fail "usage: remote.sh deploy <release-id> | rollback"
# production, old site still in public_html: refuse before touching anything unless it is the cut-over run
if [[ "$MODE" == production && -d "$WEB_ROOT" && ! -L "$WEB_ROOT" && "$CUTOVER" != 1 ]]; then
    rm -f "upload/$2.tar.gz" upload/.env
    fail "the old site is still in $WEB_ROOT: run the production deploy with cutover = true to replace it"
fi
ID="$2"
REL="$DEPLOY_PATH/releases/$ID"
SHARED="$DEPLOY_PATH/shared"

mkdir -p releases "$SHARED" backup
rm -rf "$REL" && mkdir -p "$REL"
tar -xzf "upload/$ID.tar.gz" -C "$REL"
rm -f "upload/$ID.tar.gz"

# .env (uploaded next to the tarball, rendered from GitHub secrets/variables)
mv -f upload/.env "$SHARED/.env"
chmod 600 "$SHARED/.env"

# shared storage survives releases (uploads, logs, sessions files)
[[ -d "$SHARED/storage" ]] || cp -a "$REL/backend/storage" "$SHARED/storage"
mkdir -p "$SHARED"/storage/{app/public,app/private,framework/cache/data,framework/sessions,framework/views,logs}
rm -rf "$REL/backend/storage"
ln -s "$SHARED/storage" "$REL/backend/storage"
ln -sfn "$SHARED/.env" "$REL/backend/.env"
rm -rf "$REL/backend/public/storage"
ln -s "$SHARED/storage/app/public" "$REL/backend/public/storage"   # PHP symlink() is disabled here, so no storage:link

if [[ "$MODE" == staging ]]; then
    # staging must not be indexed
    printf 'User-agent: *\nDisallow: /\n' > "$REL/backend/public/robots.txt"
    printf '\n<IfModule mod_headers.c>\n    Header set X-Robots-Tag "noindex, nofollow"\n</IfModule>\n' >> "$REL/backend/public/.htaccess"
else
    # production: public_html becomes a link into the release, so whatever else must stay reachable under the
    # main domain (staging site, the futureriderstvs mini-site) is linked back into each release's public/
    [[ -d "$HOME/staging/current/backend/public" ]] && ln -sfn "$HOME/staging/current/backend/public" "$REL/backend/public/staging"
    [[ -d "$DEPLOY_PATH/keep/futureriderstvs" ]]      && ln -sfn "$DEPLOY_PATH/keep/futureriderstvs" "$REL/backend/public/futureriderstvs"
fi

cd "$REL/backend"
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan db:seed --class=RoleSeeder --force
if [[ ! -f "$SHARED/.seeded" ]]; then   # first deploy only: website content, no demo employees/customers
    for s in ShowroomSeeder ProductSeeder BlogSeeder NewsSeeder JobOpeningSeeder; do
        "$PHP_BIN" artisan db:seed --class="$s" --force
    done
    touch "$SHARED/.seeded"
fi
"$PHP_BIN" artisan optimize
cd "$DEPLOY_PATH"

# switch
if [[ -L current ]]; then
    cur="$(readlink -f current)"
    [[ "$cur" != "$REL" ]] && echo "$cur" > previous
fi
switch_current "$REL"

# web root -> current/backend/public (made once)
TARGET="$DEPLOY_PATH/current/backend/public"
if [[ -L "$WEB_ROOT" ]]; then
    [[ "$(readlink "$WEB_ROOT")" == "$TARGET" ]] || fail "WEB_ROOT is a link to somewhere else: $(readlink "$WEB_ROOT")"
elif [[ -d "$WEB_ROOT" && "$MODE" == production ]]; then
    # the old site still lives here: only move it with an explicit cut-over
    [[ ! -e old-site/public_html ]] || fail "old-site/public_html already exists: look at it before cutting over again"
    mkdir -p old-site keep
    [[ -d "$WEB_ROOT/futureriderstvs" && ! -e keep/futureriderstvs ]] && cp -a "$WEB_ROOT/futureriderstvs" keep/
    ln -sfn "$DEPLOY_PATH/keep/futureriderstvs" "$REL/backend/public/futureriderstvs"
    mv "$WEB_ROOT" old-site/public_html && ln -s "$TARGET" "$WEB_ROOT"
    echo "Cut over: old site moved to $DEPLOY_PATH/old-site/public_html, $WEB_ROOT -> $TARGET"
elif [[ -d "$WEB_ROOT" ]]; then
    extra="$(find "$WEB_ROOT" -mindepth 1 -maxdepth 1 ! -name 'default.php' ! -name 'default.php.old.php' -print -quit)"
    [[ -z "$extra" ]] || fail "WEB_ROOT has files other than Hostinger's default.php ($extra): empty it first"
    find "$WEB_ROOT" -mindepth 1 -maxdepth 1 -exec mv -f {} backup/ \;
    rmdir "$WEB_ROOT"
    ln -s "$TARGET" "$WEB_ROOT"
    echo "Linked $WEB_ROOT -> $TARGET (old files in $DEPLOY_PATH/backup)"
else
    ln -s "$TARGET" "$WEB_ROOT"
fi

# keep the 3 newest releases (never the current or previous one)
keep_prev="$(cat previous 2>/dev/null || true)"
ls -1dt releases/*/ 2>/dev/null | sed 's:/$::' | tail -n +4 | while read -r old; do
    abs="$DEPLOY_PATH/$old"
    [[ "$abs" == "$REL" || "$abs" == "$keep_prev" ]] || rm -rf "$abs"
done

echo "Deployed $ID"
