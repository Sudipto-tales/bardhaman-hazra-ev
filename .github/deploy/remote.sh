#!/usr/bin/env bash
# Runs ON THE SERVER, called by .github/workflows/deploy-staging.yml over SSH.
#   remote.sh deploy <release-id>   unpack upload/<id>.tar.gz, migrate, cache, switch `current`
#   remote.sh rollback              point `current` back at the release before the last deploy
# Writes only inside DEPLOY_PATH and WEB_ROOT (the public_html/staging link). Nothing else.
set -euo pipefail

: "${DEPLOY_PATH:?}" "${WEB_ROOT:?}" "${PHP_BIN:?}"
DEPLOY_PATH="${DEPLOY_PATH%/}"
WEB_ROOT="${WEB_ROOT%/}"
fail() { echo "::error::$*" >&2; exit 1; }

# ---- guards: never touch production or anything outside staging ----------------
[[ "$DEPLOY_PATH" == "$HOME"/* ]]                  || fail "DEPLOY_PATH must be inside $HOME"
[[ "$DEPLOY_PATH" != *public_html* ]]              || fail "DEPLOY_PATH must be outside public_html"
[[ "$DEPLOY_PATH" != "$HOME/domains"* ]]           || fail "DEPLOY_PATH must be outside ~/domains"
[[ "$WEB_ROOT" == "$HOME"/domains/*/public_html/staging ]] || fail "WEB_ROOT must be ~/domains/<domain>/public_html/staging"
[[ -x "$PHP_BIN" ]]                                || fail "PHP_BIN $PHP_BIN not found"

cd "$DEPLOY_PATH"

switch_current() { # $1 = absolute release dir
    ln -sfn "$1" current.tmp && mv -Tf current.tmp current
}

if [[ "${1:-}" == "rollback" ]]; then
    prev="$(cat previous 2>/dev/null || true)"
    [[ -n "$prev" && -d "$prev" ]] || fail "no previous release to roll back to"
    switch_current "$prev"
    echo "Rolled back to $prev"
    exit 0
fi

[[ "${1:-}" == "deploy" && -n "${2:-}" ]] || fail "usage: remote.sh deploy <release-id> | rollback"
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

# staging must not be indexed
printf 'User-agent: *\nDisallow: /\n' > "$REL/backend/public/robots.txt"
printf '\n<IfModule mod_headers.c>\n    Header set X-Robots-Tag "noindex, nofollow"\n</IfModule>\n' >> "$REL/backend/public/.htaccess"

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

# web root: public_html/staging -> current/backend/public (made once)
TARGET="$DEPLOY_PATH/current/backend/public"
if [[ -L "$WEB_ROOT" ]]; then
    [[ "$(readlink "$WEB_ROOT")" == "$TARGET" ]] || fail "WEB_ROOT is a link to somewhere else: $(readlink "$WEB_ROOT")"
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
