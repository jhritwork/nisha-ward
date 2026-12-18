#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
PHP_BIN="${PHP_BIN:-php8.4}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
WORKER="nisha_ward-worker"
LOCK_DIR="$APP_DIR/storage/framework/deploy.lock"
LOCK_HELD=0
DEPLOY_STARTED=0
WORKER_STOPPED=0
HEALTH_URL=""

log() {
    printf '[deploy] %s\n' "$*"
}

fail() {
    printf '[deploy] ERROR: %s\n' "$*" >&2
    exit 1
}

artisan() {
    "$PHP_BIN" artisan "$@" --no-interaction
}

worker() {
    sudo -A /usr/bin/supervisorctl "$1" "$WORKER"
}

cleanup() {
    local result=$?
    trap - EXIT

    if [ "$result" -ne 0 ] && [ "$DEPLOY_STARTED" -eq 1 ]; then
        log "Deployment failed. Keeping only this app offline; no automatic code or database rollback."
        if ! artisan down --retry=60; then
            log "ERROR: Could not enforce maintenance mode. Inspect this app immediately."
        fi
        if [ "$WORKER_STOPPED" -eq 0 ] && ! worker stop; then
            log "ERROR: Could not confirm the new app's worker is stopped. Inspect Supervisor."
        fi
    fi

    if [ "$LOCK_HELD" -eq 1 ]; then
        if ! rmdir "$LOCK_DIR"; then
            log "ERROR: Could not remove deployment lock: $LOCK_DIR"
            result=1
        fi
    fi

    if [ "$result" -ne 0 ]; then
        log "Failed with exit status $result. See docs/DEPLOYMENT.md for recovery."
    fi
    exit "$result"
}

main() {
    local requested_commit="${1:-}"
    local command remote_commit target_commit status

    [ "$#" -le 1 ] || fail "Usage: bash deploy.sh [full-40-character-main-commit]"
    if [ -n "$requested_commit" ] && ! [[ "$requested_commit" =~ ^[0-9a-f]{40}$ ]]; then
        fail "Pass a full lowercase Git commit SHA, not a branch or shell expression."
    fi
    [ "$(id -u)" -ne 0 ] || fail "Run as the application owner, not root."

    cd "$APP_DIR"
    for command in "$PHP_BIN" "$COMPOSER_BIN" git npm curl sudo mysql mysqldump; do
        command -v "$command" >/dev/null || fail "Missing command: $command"
    done
    [ -f .env ] || fail "Missing .env. Complete the first installation first."
    [ -f vendor/autoload.php ] || fail "Missing vendor/autoload.php. Complete the first installation first."
    [ -d storage/framework ] || fail "Missing Laravel storage directories."
    [ -w storage/framework ] && [ -w bootstrap/cache ] || fail "Laravel runtime directories must be writable."
    [ ! -f public/hot ] || fail "Remove the development-only public/hot file deliberately before deployment."
    [ ! -e storage/framework/down ] || fail "App is already in maintenance mode. Recover the previous operation first."
    [ "$(git branch --show-current)" = main ] || fail "Server checkout must be on main."
    status="$(git status --porcelain --untracked-files=normal)"
    [ -z "$status" ] || fail "Server checkout has uncommitted changes."

    HEALTH_URL="$("$PHP_BIN" -r '
        require "vendor/autoload.php";
        $values = Dotenv\Dotenv::parse(file_get_contents(".env"));
        $expected = [
            "APP_ENV" => "production",
            "APP_DEBUG" => "false",
            "APP_MAINTENANCE_DRIVER" => "file",
            "DB_CONNECTION" => "mysql",
            "DB_DATABASE" => "nisha_ward",
            "DB_USERNAME" => "nisha_ward",
            "SESSION_DRIVER" => "database",
            "SESSION_DOMAIN" => "null",
            "SESSION_COOKIE" => "nisha_ward_session",
            "SESSION_SECURE_COOKIE" => "true",
            "CACHE_STORE" => "database",
            "QUEUE_CONNECTION" => "database",
            "BACKUPS_ENABLED" => "true",
        ];
        foreach ($expected as $key => $value) {
            if (($values[$key] ?? null) !== $value) {
                fwrite(STDERR, "[deploy] Invalid or missing deployment setting: ".$key.PHP_EOL);
                exit(1);
            }
            if (strlen($values["BACKUP_PASSWORD"] ?? "") < 16) {
                fwrite(STDERR, "[deploy] Set a private BACKUP_PASSWORD of at least 16 characters before deployment.".PHP_EOL);
                exit(1);
            }
        }
        if (empty($values["APP_KEY"]) || ! empty($values["DB_URL"])
            || ! in_array($values["DB_HOST"] ?? "", ["localhost", "127.0.0.1"], true)) {
            fwrite(STDERR, "[deploy] Require an existing APP_KEY, local MySQL, and no DB_URL override.".PHP_EOL);
            exit(1);
        }
        $url = $values["APP_URL"] ?? "";
        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || parse_url($url, PHP_URL_SCHEME) !== "https"
            || parse_url($url, PHP_URL_USER) !== null
            || parse_url($url, PHP_URL_QUERY) !== null
            || parse_url($url, PHP_URL_FRAGMENT) !== null
            || ! in_array(parse_url($url, PHP_URL_PATH), [null, "", "/"], true)) {
            fwrite(STDERR, "[deploy] APP_URL must be an HTTPS origin without credentials, path, query or fragment.".PHP_EOL);
            exit(1);
        }
        echo rtrim($url, "/")."/up";
    ')"

    if ! mkdir "$LOCK_DIR"; then
        fail "Deployment lock exists or cannot be created: $LOCK_DIR"
    fi
    LOCK_HELD=1

    artisan config:clear
    "$PHP_BIN" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $expected = [
            "app.env" => "production",
            "app.debug" => false,
            "app.maintenance.driver" => "file",
            "database.default" => "mysql",
            "database.connections.mysql.database" => "nisha_ward",
            "database.connections.mysql.username" => "nisha_ward",
            "cache.default" => "database",
            "session.driver" => "database",
            "session.domain" => null,
            "session.cookie" => "nisha_ward_session",
            "session.secure" => true,
            "queue.default" => "database",
        ];
        foreach ($expected as $key => $value) {
            if (config($key) !== $value) {
                fwrite(STDERR, "[deploy] Unsafe effective configuration: ".$key.PHP_EOL);
                exit(1);
            }
        }
        if (! empty(config("database.connections.mysql.url"))
            || ! in_array(config("database.connections.mysql.host"), ["localhost", "127.0.0.1"], true)) {
            fwrite(STDERR, "[deploy] Require local MySQL without a database URL override.".PHP_EOL);
            exit(1);
        }
        foreach (["cache.stores.database.connection", "cache.stores.database.lock_connection",
            "session.connection", "queue.connections.database.connection"] as $key) {
            if (! in_array(config($key), [null, "mysql"], true)) {
                fwrite(STDERR, "[deploy] Unsafe database connection override: ".$key.PHP_EOL);
                exit(1);
            }
        }
        if (config("backup.enabled") !== true
            || ! is_string(config("backup.password"))
            || strlen(config("backup.password")) < 16) {
            fwrite(STDERR, "[deploy] Enable backups and configure a BACKUP_PASSWORD of at least 16 characters.".PHP_EOL);
            exit(1);
        }
        if (! extension_loaded("zip") || ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            fwrite(STDERR, "[deploy] PHP CLI requires the ZIP extension with AES-256 encryption support.".PHP_EOL);
            exit(1);
        }
    '

    [ ! -e storage/app/private/backups/.operations.lock ] ||
        fail "A backup operation lock exists. Inspect active operations; do not delete the lock blindly."

    log "Fetching main; current revision: $(git rev-parse HEAD)"
    git fetch --no-tags origin main
    remote_commit="$(git rev-parse --verify 'FETCH_HEAD^{commit}')"
    target_commit="${requested_commit:-$remote_commit}"
    git cat-file -e "${target_commit}^{commit}"
    git merge-base --is-ancestor "$target_commit" "$remote_commit" ||
        fail "Requested commit is not on fetched origin/main."
    git merge-base --is-ancestor HEAD "$target_commit" ||
        fail "Refusing a rollback or divergent history; use the documented recovery process."
    worker status

    log "Deploying $target_commit; entering maintenance mode for this app only."
    DEPLOY_STARTED=1
    artisan down --retry=60
    worker stop
    WORKER_STOPPED=1

    artisan portfolio:backup --require-maintenance

    git merge --ff-only "$target_commit"
    "$PHP_BIN" "$(command -v "$COMPOSER_BIN")" install \
        --no-dev --prefer-dist --optimize-autoloader --no-interaction
    "$PHP_BIN" "$(command -v "$COMPOSER_BIN")" check-platform-reqs --no-dev
    npm ci --engine-strict --no-audit --no-fund
    npm run build
    [ -s public/build/manifest.json ] || fail "Vite build did not produce public/build/manifest.json."

    artisan config:clear
    artisan migrate --force
    artisan optimize
    artisan up

    status="$(curl --silent --show-error --fail \
        --retry 5 --retry-connrefused --retry-delay 2 \
        --connect-timeout 5 --max-time 15 \
        --output /dev/null --write-out '%{http_code}' "$HEALTH_URL")"
    [ "$status" = 200 ] || fail "HTTPS health check returned $status, expected 200."

    WORKER_STOPPED=0
    worker start
    worker status
    DEPLOY_STARTED=0
    log "Deployed $target_commit successfully. Verify login, database-backed pages and uploads."
}

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

# Keep execution in memory if the fast-forward updates this script itself.
{ main "$@"; exit 0; }
