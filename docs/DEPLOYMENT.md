# Deployment: shared Oracle server

This guide covers a fresh installation and repeat deployments of this application.
Run server commands as `ubuntu`, unless `sudo -A` is explicitly shown.
The development Docker Compose configuration is not used on this server.

## Application boundaries

| Component | This application | Existing application: do not change |
| --- | --- | --- |
| Public URL | `https://nisha.relaxbuddy.in` | `https://garvitest.relaxbuddy.in` |
| Checkout | `/var/www/nisha_ward` | `/var/www/garvi_test` |
| Git branch | `main` | Existing branch/settings |
| MySQL database/user | `nisha_ward` / `nisha_ward` | `garvi_test` / `garvi_test` |
| Nginx site | `nisha_ward` | `garvi_test` |
| PHP-FPM pool/socket | `nisha_ward` / `/run/php/php8.4-fpm-nisha_ward.sock` | Existing pool/socket |
| Supervisor program | `nisha_ward-worker` | `garvi_test-worker` |
| Session cookie | `nisha_ward_session` | Existing cookie |

Both apps share Nginx, PHP-FPM 8.4, MySQL and server resources. Separate names
avoid accidental collisions, but the shared `ubuntu` account is not a security
boundary. Never run `supervisorctl restart all`, replace the existing crontab,
change the default PHP version, flush Redis, or overwrite the existing site.
The deployment script does not reload or restart Nginx, PHP-FPM or MySQL.

The server address recorded during setup is `130.210.110.141`; confirm it is
still current before editing DNS. No credentials belong in this document or Git.

## 1. First-installation prerequisites

From your Mac, connect with your existing SSH configuration:

```sh
ssh fieldsales
```

Check the existing site, resources and installed versions:

```sh
curl -I https://garvitest.relaxbuddy.in
df -h /
free -h
php8.4 -v
composer --version
node --version
npm --version
sudo -A nginx -t
sudo -A supervisorctl status
```

- The current locked production PHP dependencies require at least PHP 8.4.1.
  Development uses PHP 8.5; verify the installed platform on every deployment.
- Use maintained Node 22, at least 22.12, for the current Vite build.
- PHP needs the standard Laravel extensions plus PDO MySQL, GD, Intl, ZIP and
  BCMath used by this application. Use `php8.4 -m` to inspect extensions.
- `mysql` and `mysqldump` must be available for backups.
- Install only missing packages. Package installation may reload shared services;
  do it in a planned window, not as part of routine CI/CD.
- Take a verified backup of the existing app before changing shared configuration.

In the `relaxbuddy.in` DNS zone, add an A record named `nisha` pointing at the
current server IP. Keep `garvitest` unchanged. Do not add an AAAA record without
working IPv6. Existing inbound TCP 80/443 rules serve both hostnames.

## 2. Source checkout and repository access

```sh
sudo -A install -d -o ubuntu -g ubuntu -m 755 /var/www/nisha_ward
git clone --branch main git@github.com:jhritwork/nisha-ward.git /var/www/nisha_ward
cd /var/www/nisha_ward
cp .env.example .env
chmod 600 .env
```

For a private repository, the existing app's repository deploy key may not work.
Create a separate read-only key for `jhritwork/nisha-ward` and an additional SSH
host alias if necessary. Do not replace the existing key or host configuration.
If using an alias, clone using that alias; the resulting `origin` is retained
by the deployment script. Verify GitHub's published host-key fingerprint before
trusting a new SSH host key.

## 3. Database and environment

Create a database and user dedicated to this app:

```sh
sudo -A env MYSQL_HISTFILE=/dev/null mysql
```

Execute the following SQL, replacing the password placeholder privately:

```sql
CREATE DATABASE nisha_ward CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nisha_ward'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_UNIQUE_PASSWORD';
GRANT ALL PRIVILEGES ON nisha_ward.* TO 'nisha_ward'@'localhost';
EXIT;
```

Edit `.env`, retaining the remaining keys from `.env.example`:

```dotenv
APP_NAME="Nisha Ward"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://nisha.relaxbuddy.in
APP_MAINTENANCE_DRIVER=file

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nisha_ward
DB_USERNAME=nisha_ward
DB_PASSWORD="REPLACE_WITH_A_UNIQUE_PASSWORD"

SESSION_DRIVER=database
SESSION_COOKIE=nisha_ward_session
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true

CACHE_STORE=database
CACHE_PREFIX=nisha_ward_cache_
QUEUE_CONNECTION=database

LOG_LEVEL=warning
MAIL_MAILER=log
PRIVACY_APPROVED=false
BACKUPS_ENABLED=false
```

`DB_HOST=mysql` is only for Docker; it is wrong for this installation.
Do not set `DB_URL` or alternate session/cache/queue database connections.
Keep one `LOG_LEVEL` definition. `APP_PORT` is not used by this deployment.
Do not export unrelated Laravel configuration variables into the deployment
account's environment: process environment variables can override `.env`.

The blank key is generated in the next step. Preserve the resulting `APP_KEY`
securely: it protects encrypted sessions and stored SMTP credentials. Never
regenerate it during a routine deployment.

## 4. Initialize the application once

```sh
cd /var/www/nisha_ward
php8.4 "$(command -v composer)" install \
  --no-dev --prefer-dist --optimize-autoloader --no-interaction
php8.4 "$(command -v composer)" check-platform-reqs --no-dev
npm ci --engine-strict --no-audit --no-fund
npm run build
php8.4 artisan key:generate --no-interaction
php8.4 artisan migrate --force --no-interaction
php8.4 artisan storage:link --no-interaction
chmod -R u+rwX storage bootstrap/cache
php8.4 artisan portfolio:create-admin
php8.4 artisan optimize --no-interaction
```

Run commands individually and stop on failure. Artisan cannot run before
`vendor/autoload.php` exists. Do not use `composer update` or
`--ignore-platform-reqs` on the server. Administrator creation is interactive;
never supply real passwords as command arguments.

This creates an empty installation. Moving existing local content, private
attachments and media requires a separately verified migration, not seeding or
`migrate:fresh`. Do not run the MySQL test suite against live databases.

## 5. Dedicated PHP-FPM pool

Create `/etc/php/8.4/fpm/pool.d/nisha_ward.conf`:

```ini
[nisha_ward]
user = ubuntu
group = ubuntu
listen = /run/php/php8.4-fpm-nisha_ward.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = ondemand
pm.max_children = 3
pm.process_idle_timeout = 10s
pm.max_requests = 500
php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 8M
php_admin_value[post_max_size] = 80M
php_admin_flag[expose_php] = off
php_admin_flag[opcache.validate_timestamps] = on
php_admin_value[opcache.revalidate_freq] = 0
```

Timestamp validation is required for this in-place deployment script, which does
not reload shared PHP-FPM. Do not enable PHP preloading for this pool without
revising the deployment strategy.

```sh
sudo -A php-fpm8.4 -t &&
sudo -A systemctl reload php8.4-fpm
ls -l /run/php/php8.4-fpm-nisha_ward.sock
```

If systemd reports that service definitions changed on disk:

```sh
sudo -A systemctl daemon-reload
sudo -A systemctl reload php8.4-fpm
```

`daemon-reload` rereads service definitions; it does not restart applications.
The PHP-FPM reload is graceful but affects a shared service. Recheck the existing
site after this one-time configuration change.

## 6. Separate Nginx site and HTTPS

Create `/etc/nginx/sites-available/nisha_ward`:

```nginx
server {
    listen 80;
    server_name nisha.relaxbuddy.in;
    root /var/www/nisha_ward/public;
    index index.php;
    charset utf-8;
    client_max_body_size 80m;

    access_log /var/log/nginx/nisha_ward.access.log;
    error_log /var/log/nginx/nisha_ward.error.log;

    add_header X-Content-Type-Options nosniff always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;
    add_header X-Frame-Options SAMEORIGIN always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /index.php {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.4-fpm-nisha_ward.sock;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_hide_header X-Powered-By;
    }

    location ~* \.php(?:/|$) {
        return 404;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the new site once, without disabling any existing site:

```sh
sudo -A ln -s /etc/nginx/sites-available/nisha_ward /etc/nginx/sites-enabled/nisha_ward
sudo -A nginx -t && sudo -A systemctl reload nginx
sudo -A certbot --nginx --cert-name nisha-ward -d nisha.relaxbuddy.in --redirect
sudo -A nginx -t
curl -I https://nisha.relaxbuddy.in
curl -I https://garvitest.relaxbuddy.in
```

Certbot updates the new hostname's site and creates a separate certificate.
Do not replace or expand the existing site's certificate.
Keep the web root at `public/`; private attachments and backups must never be
exposed through Nginx. Do not use recursive `chmod 777`.

## 7. Worker, scheduler and deployment permissions

Create `/etc/supervisor/conf.d/nisha_ward-worker.conf`:

```ini
[program:nisha_ward-worker]
directory=/var/www/nisha_ward
command=/usr/bin/php8.4 /var/www/nisha_ward/artisan queue:work database --sleep=3 --tries=3 --timeout=60 --max-time=3600
user=ubuntu
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
stopwaitsecs=90
redirect_stderr=true
stdout_logfile=/var/www/nisha_ward/storage/logs/worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
```

```sh
sudo -A supervisorctl reread
sudo -A supervisorctl update nisha_ward-worker
sudo -A supervisorctl status
```

Using `crontab -e`, append this line without deleting existing entries:

```cron
* * * * * cd /var/www/nisha_ward && /usr/bin/php8.4 artisan schedule:run >> /var/www/nisha_ward/storage/logs/scheduler.log 2>&1
```

Arrange log rotation for `scheduler.log` and the application's logs.
Scheduled tasks in this app do not opt into maintenance-mode execution. Do not
add such tasks without coordinating them with deployments. Ensure no manual
imports, backup/restore operations, or other writers are running during deploys.
Maintenance blocks new web requests, not requests already executing; deploy in
a quiet window and let active requests drain before a consistency-critical
backup. Use backward-compatible migrations; this is not a zero-downtime strategy.

For noninteractive deployments, grant only the required worker operations using
`sudo -A visudo -f /etc/sudoers.d/nisha-ward-deploy`:

```sudoers
ubuntu ALL=(root) NOPASSWD: /usr/bin/supervisorctl status nisha_ward-worker, /usr/bin/supervisorctl stop nisha_ward-worker, /usr/bin/supervisorctl start nisha_ward-worker
```

Confirm `/usr/bin/supervisorctl` is the actual executable path first. Both
`deploy.sh` and this rule must use that exact path. Validate with:

```sh
sudo -A visudo -c
sudo -A /usr/bin/supervisorctl status nisha_ward-worker
```

The script uses `sudo -A`, never a password in a command or CI variable. The
exact commands above must work without prompting for CI. Do not grant CI
unrestricted new sudo privileges. The current `ubuntu` account may already have
broad server access; a dedicated restricted deployment account is a separate
hardening task.

## 8. Backups are mandatory before scripted updates

Before using `deploy.sh` on the initialized installation:

1. Configure approved privacy/retention values under **Admin → Website Settings
   → Citizen Connect & email**, including a positive backup-retention period.
   This does not require opening citizen intake.
2. Set `BACKUPS_ENABLED=true` and a private random `BACKUP_PASSWORD` of at least
   16 characters in `.env`.
3. Keep the matching `.env`, `APP_KEY` and backup password securely and separately.
4. Arrange encrypted off-host copies and prove recovery using the procedures in
   [README.md](../README.md#backup-and-restore).

The script creates and verifies an encrypted database/media backup with the
currently deployed code before updating the checkout. If backup creation fails
or is disabled, deployment fails closed. It does not configure off-host storage
or claim that a checksum check is a successful restore drill.

Before maintenance begins, the script checks backup enablement, password
presence/minimum length, PHP CLI ZIP/AES support, MySQL client availability and
an existing backup-operation lock. These checks do not prove MySQL privileges,
available disk space or archive creation; the real backup must still succeed.
Passwords are never printed.

For a restore drill, provision only the documented isolated
`ward_portfolio_testing` database and its required permissions deliberately.
The live app user is not given access to the existing application's database.
Never run tests and a restore drill concurrently.

## 9. Routine deployments

Commit and push reviewed, tested changes to `main`. The script must already
exist in the server checkout; for the first adoption only, fetch and fast-forward
the reviewed documentation/script commit manually in a quiet deployment window.
If that commit also changes application code, use maintenance mode and pause the
worker before that manual update, then follow the recovery/completion commands
below before beginning normal scripted deployments.

For subsequent deployments:

```sh
ssh fieldsales
cd /var/www/nisha_ward
bash deploy.sh
```

To deploy the exact tested commit from `main`:

```sh
bash deploy.sh FULL_40_CHARACTER_LOWERCASE_COMMIT_SHA
```

Optional executable overrides are `PHP_BIN` and `COMPOSER_BIN`; defaults are
`php8.4` and `composer`. Example:

```sh
PHP_BIN=/usr/bin/php8.4 COMPOSER_BIN=/usr/local/bin/composer bash deploy.sh
```

The script:

1. Refuses root execution, dirty/non-`main` checkouts, missing dependencies,
   unsafe application/database settings, development Vite markers, or existing
   maintenance mode.
2. Acquires this app's deployment lock and validates effective configuration.
3. Fetches `origin/main`, accepts only commits reachable from it, and permits
   only fast-forward updates from the deployed revision.
4. Enables maintenance mode and stops only `nisha_ward-worker`.
5. Creates a required verified encrypted backup using the old code.
6. Fast-forwards code, installs locked production Composer dependencies,
   checks the PHP platform, and builds locked frontend dependencies.
7. Runs migrations, caches configuration/routes/views, and brings this app up.
8. Requires HTTP 200 from `${APP_URL}/up`, then starts and checks its worker.

It exits nonzero on errors, never generates keys, never runs seeders, never
uses `migrate:fresh`, and never resets server-side Git changes. The deployment
lock covers the script run, including fetch, backup and migration.
Node builds consume shared CPU and memory: monitor both apps and deploy during
quiet periods. The existing app is not intentionally stopped, but no shared
server can guarantee freedom from resource contention or infrastructure faults.

The first install's public storage link must already exist. `/up` tests
application boot, not every query, upload, notification or page. Verify both
apps' logins, new-app uploads, published content and worker logs after deployment.

## 10. CI/CD invocation

Keep the server's repository deploy key read-only and separate from the key
used by CI to SSH into the server. Store the latter in your CI secret manager;
never commit keys, `.env`, backup archives or credentials.

After tests pass, configure an SSH deployment job to:

- run only for trusted pushes to `main`, never untrusted pull requests;
- use a protected deployment environment with appropriate approval;
- serialize jobs for this server/app and **not cancel a running deployment**;
- load an SSH key from its secret store;
- verify the server against a pinned, independently verified SSH host key;
- pass the tested full commit SHA to the command below.

Once SSH authentication and verified `known_hosts` are provisioned in the runner:

```sh
ssh -o BatchMode=yes -o StrictHostKeyChecking=yes ubuntu@YOUR_SERVER_HOST \
  "cd /var/www/nisha_ward && bash deploy.sh '${GITHUB_SHA}'"
```

For GitHub Actions, `GITHUB_SHA` is supplied by the runner. Other providers should
substitute their tested commit variable. Only interpolate trusted full SHAs,
not PR titles, branch names, or arbitrary user input. The script validates the
SHA again. An older queued job cannot roll back a newer deployed commit.

The remote account must have a working noninteractive `origin` connection and
the exact passwordless Supervisor commands from step 7. Propagate the SSH exit
status to CI; do not append `|| true`. Set a sufficient job timeout for backups
and dependency installation. A timeout or SSH disconnect may interrupt the
deployment and requires inspection; do not automatically retry with a reset.

This repository supplies the server-side script and invocation, not an enabled
provider-specific workflow or a claim that CI secrets have been configured.

## 11. Failure recovery

### Backup failed before code was updated

If the output stops at `portfolio:backup`, before `git merge`, dependency
installation or migrations, the previously deployed code and schema are still
in place. Provided no unrelated operation is in progress, restore that version:

```sh
cd /var/www/nisha_ward
php8.4 artisan up --no-interaction &&
sudo -A /usr/bin/supervisorctl start nisha_ward-worker &&
sudo -A /usr/bin/supervisorctl status nisha_ward-worker
curl -f https://nisha.relaxbuddy.in/up
```

Check `BACKUPS_ENABLED=true` and a private `BACKUP_PASSWORD` of at least 16
characters in `.env`, then run `php8.4 artisan config:clear --no-interaction`.
Do not post the password or the full environment file in logs or support chats.
On the original script, `ERROR (not running)` during cleanup means the already
stopped worker received a second stop request; it is not the backup failure.

If settings are correct, inspect CLI ZIP/AES support, `mysqldump` availability,
disk space, backup directory permissions and any operation lock. Never remove
an operation lock without confirming no backup/restore process is active and
reviewing retained recovery state.

### Failure during or after code update

Before maintenance begins, a failure leaves the running app alone apart from
refreshing its own configuration cache. After maintenance begins, the script
attempts to leave only this app in maintenance with its worker stopped. It
does not automatically revert code, dependencies, migrations, or media.

Inspect the command output, `storage/logs/laravel.log`, `worker.log`, Nginx's
new-app error log, current Git revision and migration status. Do not expose
credentials or citizen data in CI logs or support messages.

After fixing the cause, complete installation/build/migration using the
appropriate commands below. Do not blindly rerun migrations after a partially
failed schema operation; first inspect the migration and database state.

```sh
cd /var/www/nisha_ward
git rev-parse HEAD
php8.4 artisan migrate:status --no-interaction
php8.4 "$(command -v composer)" install \
  --no-dev --prefer-dist --optimize-autoloader --no-interaction
php8.4 "$(command -v composer)" check-platform-reqs --no-dev
npm ci --engine-strict --no-audit --no-fund
npm run build
php8.4 artisan config:clear --no-interaction
php8.4 artisan migrate --force --no-interaction
php8.4 artisan optimize --no-interaction
php8.4 artisan up --no-interaction
curl -f https://nisha.relaxbuddy.in/up
sudo -A /usr/bin/supervisorctl start nisha_ward-worker
sudo -A /usr/bin/supervisorctl status nisha_ward-worker
```

Run each command deliberately; do not proceed past a failure. Only run `up`
after confirming code, dependencies, database and media are consistent. If the
health check fails after `up`, put the new app back down and investigate.

For incompatible changes, plan restoration from the pre-deployment encrypted
backup and the matching code/dependencies. Review the actual live-restore
confirmation for this installation: `--confirm=RESTORE:nisha_ward`. Do not
copy the README's example database name blindly. Never restore over
`garvi_test`; never automatically roll back migrations.

Normal exits remove `storage/framework/deploy.lock`. After a machine crash or
SIGKILL, verify no deployment is still running, inspect both deployment and
backup recovery state, and only then remove the empty deployment lock:

```sh
rmdir /var/www/nisha_ward/storage/framework/deploy.lock
```

Backup locks are separate; follow the README's backup recovery procedure.
Never remove an active lock or retained recovery directories blindly.

## 12. Changing the domain

Keep the checkout, database/user, session cookie and worker names unchanged.

1. Point the new hostname at this server.
2. Configure its Nginx hostname and valid HTTPS certificate without modifying
   the existing app's site.
3. Update this app's `APP_URL`. Keep `SESSION_DOMAIN=null` for host-only cookies.
4. Run `php8.4 artisan optimize --no-interaction` and
   `php8.4 artisan queue:restart --no-interaction` in this app's directory.
5. Verify login, uploads, canonical URLs, sitemap and notification links.
6. Redirect the old hostname to the new one. Keep valid TLS for the old hostname
   while it serves HTTPS redirects.

The deploy script derives its health URL from `.env`, so no domain is hardcoded
in the script. Existing sessions do not automatically transfer between domains.

## Local script checks

These checks use isolated temporary fixtures and command doubles, not the live
server, database or production application:

```sh
bash -n deploy.sh tests/Deployment/deploy-test.sh
bash tests/Deployment/deploy-test.sh
```
