#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd -P)"
REAL_PHP="$(command -v php)"
TEST_ROOT="$(mktemp -d "${TMPDIR:-/tmp}/nisha-deploy-tests.XXXXXX")"
trap 'rm -r -- "$TEST_ROOT"' EXIT

mkdir "$TEST_ROOT/bin"
cat > "$TEST_ROOT/bin/command-double" <<'STUB'
#!/usr/bin/env bash
set -euo pipefail
name="$(basename "$0")"

if [ "$name" = php8.4 ] && [ "${1:-}" = -r ]; then
    if [[ "$2" == *'Dotenv\Dotenv::parse'* ]]; then
        exec "$REAL_PHP" "$@"
    fi
    "$REAL_PHP" -r 'token_get_all("<?php ".$argv[1], TOKEN_PARSE);' "$2"
    printf 'effective-config-check\n' >> "$EVENTS"
    [ "$SCENARIO" != effective-config-failure ]
    exit
fi

printf '%s %s\n' "$name" "$*" >> "$EVENTS"
case "$name" in
    id)
        echo 1000
        ;;
    git)
        case "$1" in
            branch) echo main ;;
            status)
                if [ "$SCENARIO" = dirty ]; then echo ' M app/Example.php'; fi
                ;;
            rev-parse)
                if [ "$2" = HEAD ]; then
                    printf '%040d\n' 1
                else
                    printf '%040d\n' 2
                fi
                ;;
            merge-base)
                if [ "$SCENARIO" = divergent ] && [ "$3" = HEAD ]; then exit 1; fi
                ;;
        esac
        ;;
    php8.4)
        case "$2" in
            down) touch storage/framework/down ;;
            up) rm storage/framework/down ;;
            portfolio:backup)
                if [ "$SCENARIO" = backup-failure ]; then exit 7; fi
                ;;
            migrate)
                if [ "$SCENARIO" = migration-failure ]; then exit 8; fi
                ;;
        esac
        ;;
    npm)
        if [ "$1" = run ] && [ "$SCENARIO" != missing-assets ]; then
            mkdir -p public/build
            printf '{}\n' > public/build/manifest.json
        fi
        ;;
    curl)
        if [ "$SCENARIO" = health-failure ]; then
            printf '503'
        elif [ "$SCENARIO" = health-redirect ]; then
            printf '302'
        else
            printf '200'
        fi
        ;;
    sudo)
        if [ "$3" = stop ]; then
            if [ -e worker.stopped ]; then
                printf 'ERROR (not running)\n' >&2
                exit 2
            fi
            touch worker.stopped
        elif [ "$3" = start ]; then
            rm worker.stopped
        fi
        ;;
esac
STUB
chmod +x "$TEST_ROOT/bin/command-double"
for command in id git php8.4 composer npm curl sudo mysql mysqldump; do
    ln -s command-double "$TEST_ROOT/bin/$command"
done

fixture() {
    local scenario="$1"
    APP="$TEST_ROOT/$scenario"
    mkdir -p "$APP/storage/framework" "$APP/bootstrap/cache" "$APP/public"
    cp "$ROOT/deploy.sh" "$APP/deploy.sh"
    ln -s "$ROOT/vendor" "$APP/vendor"
    cat > "$APP/.env" <<'ENV'
APP_ENV=production
APP_DEBUG=false
APP_KEY=test-key-not-a-real-secret
APP_URL=https://nisha.example.test
APP_MAINTENANCE_DRIVER=file
DB_CONNECTION=mysql
DB_HOST=localhost
DB_DATABASE=nisha_ward
DB_USERNAME=nisha_ward
SESSION_DRIVER=database
SESSION_DOMAIN=null
SESSION_COOKIE=nisha_ward_session
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
BACKUPS_ENABLED=true
BACKUP_PASSWORD=not-a-real-password-for-tests
ENV
    EVENTS="$APP/events"
    : > "$EVENTS"
}

run_deploy() {
    local scenario="$1"
    shift
    PATH="$TEST_ROOT/bin:$PATH" REAL_PHP="$REAL_PHP" \
        EVENTS="$EVENTS" SCENARIO="$scenario" \
        bash "$APP/deploy.sh" "$@" > "$APP/output" 2>&1
}

assert_has() {
    if ! grep -Fq -- "$2" "$1"; then
        printf 'FAIL: expected %s in %s\n' "$2" "$1" >&2
        cat "$APP/output" >&2
        exit 1
    fi
}

assert_absent() {
    if grep -Fq -- "$2" "$1"; then
        printf 'FAIL: unexpected %s in %s\n' "$2" "$1" >&2
        cat "$APP/output" >&2
        exit 1
    fi
}

expect_failure() {
    if run_deploy "$@"; then
        printf 'FAIL: deployment unexpectedly succeeded: %s\n' "$1" >&2
        exit 1
    fi
}

fixture success
run_deploy success "$(printf '%040d' 2)"
assert_has "$EVENTS" 'git merge --ff-only'
assert_has "$EVENTS" 'artisan portfolio:backup --require-maintenance'
assert_has "$EVENTS" 'composer install --no-dev'
assert_has "$EVENTS" 'npm ci --engine-strict'
assert_has "$EVENTS" 'artisan migrate --force'
assert_has "$EVENTS" 'sudo -A /usr/bin/supervisorctl start nisha_ward-worker'
assert_has "$EVENTS" 'https://nisha.example.test/up'
assert_absent "$EVENTS" garvi
[ ! -e "$APP/storage/framework/down" ]
[ ! -e "$APP/storage/framework/deploy.lock" ]
printf 'PASS: successful pinned deployment and app-scoped commands\n'

for scenario in backup-failure migration-failure missing-assets health-failure health-redirect; do
    fixture "$scenario"
    expect_failure "$scenario"
    [ -f "$APP/storage/framework/down" ]
    [ ! -e "$APP/storage/framework/deploy.lock" ]
    assert_absent "$EVENTS" 'supervisorctl start'
    assert_absent "$APP/output" 'ERROR (not running)'
    [ "$(grep -Fc 'supervisorctl stop' "$EVENTS")" -eq 1 ]
    if [ "$scenario" = backup-failure ]; then
        assert_absent "$EVENTS" 'git merge --ff-only'
        assert_absent "$EVENTS" 'composer install'
    fi
    printf 'PASS: %s leaves app offline, worker stopped and lock released\n' "$scenario"
done

for scenario in dirty divergent effective-config-failure; do
    fixture "$scenario"
    expect_failure "$scenario"
    [ ! -e "$APP/storage/framework/down" ]
    [ ! -e "$APP/storage/framework/deploy.lock" ]
    assert_absent "$EVENTS" 'supervisorctl stop'
    assert_absent "$EVENTS" 'git merge --ff-only'
    printf 'PASS: %s rejected before maintenance\n' "$scenario"
done

fixture wrong-database
printf '\nDB_DATABASE=garvi_test\n' >> "$APP/.env"
expect_failure wrong-database
assert_has "$APP/output" 'Invalid or missing deployment setting: DB_DATABASE'
assert_absent "$EVENTS" 'artisan down'
assert_absent "$EVENTS" 'supervisorctl'
printf 'PASS: existing application database rejected\n'

fixture locked
mkdir "$APP/storage/framework/deploy.lock"
expect_failure locked
[ -d "$APP/storage/framework/deploy.lock" ]
assert_absent "$EVENTS" 'artisan down'
assert_absent "$EVENTS" 'git fetch'
printf 'PASS: concurrent deployment lock respected and not removed\n'

fixture invalid-sha
expect_failure invalid-sha main
assert_has "$APP/output" 'Pass a full lowercase Git commit SHA'
assert_absent "$EVENTS" 'artisan down'
printf 'PASS: invalid commit rejected\n'

fixture already-down
touch "$APP/storage/framework/down"
expect_failure already-down
assert_has "$APP/output" 'App is already in maintenance mode'
assert_absent "$EVENTS" 'supervisorctl'
printf 'PASS: existing maintenance operation left untouched\n'

fixture backups-disabled
printf '\nBACKUPS_ENABLED=false\n' >> "$APP/.env"
expect_failure backups-disabled
assert_has "$APP/output" 'Invalid or missing deployment setting: BACKUPS_ENABLED'
assert_absent "$EVENTS" 'artisan down'
assert_absent "$EVENTS" 'supervisorctl stop'
printf 'PASS: disabled backups rejected without taking the site offline\n'

fixture backup-password-missing
printf '\nBACKUP_PASSWORD=\n' >> "$APP/.env"
expect_failure backup-password-missing
assert_has "$APP/output" 'BACKUP_PASSWORD of at least 16 characters'
assert_absent "$EVENTS" 'artisan down'
assert_absent "$EVENTS" 'supervisorctl stop'
printf 'PASS: missing backup password rejected without taking the site offline\n'
