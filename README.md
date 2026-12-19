# Ward Member Digital Portfolio

A single-member public portfolio and private digital office built with
Laravel, Blade, Bootstrap 5, Fortify, Livewire 4, and MySQL. The initial
identity is BJP-inspired; party branding is configurable and separate
from member content. No official government affiliation is implied.

The [build specification](docs/ward_member_digital_portfolio_build_spec.md)
defines the scope and delivery phases.

## Docker development

Requirements: Docker Desktop (or Docker Engine with Compose) and an
available local port (8080 by default). Host PHP, Composer, Node, and MySQL
are not required.

1. Copy `.env.example` to `.env`. Replace the example `DB_PASSWORD` with
   a randomly generated local password before first starting MySQL.
   Never commit `.env`.
2. Start PHP and MySQL first (the web health check needs installed dependencies):

   ```sh
   docker compose up -d --build --wait mysql app
   ```

3. Install locked dependencies and initialize the application:

   ```sh
   docker compose exec -T app composer install --no-interaction
   docker compose exec -T app php artisan key:generate
   docker compose exec -T app php artisan migrate --force
   docker compose exec -T app php artisan storage:link
   docker compose run --rm node ci
   docker compose run --rm node run build
   docker compose up -d --wait web
   ```

4. Create an administrator interactively, then open
   <http://localhost:8080>. Sign in at `/login`; the admin area is `/admin`.
   There is no seeded login or shared default password:

   ```sh
   docker compose exec app php artisan portfolio:create-admin
   ```

   The command securely prompts for account details and password. To add
   an assistant, use the same command with `--assistant`. Do not pass real
   passwords on the command line.

   Afterwards, manage staff under **Admin → Users**. Administrators can
   create accounts, change roles, reset passwords, and deactivate staff.
   On mobile, open **Menu** to access grouped navigation, your account,
   and sign out. Desktop navigation remains visible in the sidebar.
   Assistants cannot manage other accounts. Everyone can change their own
   password under **My account**. Sensitive changes require the current
   administrator/account password; password and access changes revoke
   existing sessions. For operator-assisted recovery of an active account:

   ```sh
   docker compose exec app php artisan portfolio:reset-password
   ```

   Recovery prompts interactively; passwords are never command arguments.

PHP/Blade changes appear immediately through bind mounts. Rebuild assets
after CSS/JavaScript changes. To use another port, set both `APP_PORT` and
`APP_URL` in `.env`, then run `docker compose up -d --force-recreate web`.

Services belong to the `ward-portfolio` Compose project. MySQL is not
published to the host. Nginx binds to localhost only; this is a development
configuration, not a production deployment template.

```sh
docker compose ps
docker compose logs --tail=80 app web
docker compose stop
docker compose up -d --wait
```

Stopping services preserves the named MySQL volume. Do not remove it
unless intentionally destroying this installation's data. Database
names and username are fixed in Compose and the testing configuration;
change them together if customizing. Changing `DB_PASSWORD` after volume
initialization also requires deliberately rotating the MySQL user's
password; editing `.env` alone does not change an existing MySQL user.

## Environment

| Variable | Purpose |
| --- | --- |
| `APP_NAME` | Application name |
| `APP_URL`, `APP_PORT` | Canonical development URL and host port |
| `APP_KEY` | Generated encryption key; retain securely |
| `APP_DEBUG` | Local only; must be false in production |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT` | `mysql`, `3306` inside Compose |
| `DB_DATABASE`, `DB_USERNAME` | `ward_portfolio`, `ward` |
| `DB_PASSWORD` | Private credential; set before initialization |
| `SESSION_ENCRYPT` | Encrypt sessions; enabled by default |
| `MAIL_*` | Optional maintained Laravel mail transport configuration |
| `QUEUE_CONNECTION` | Database-backed jobs by default |
| `PRIVACY_APPROVED` | Keep `false` until the owner approves the notice and policy |
| `PRIVACY_NOTICE_VERSION` | Identifier of the accepted notice |
| `PRIVACY_CONTACT` | Approved public privacy contact |
| `CITIZEN_RETENTION_DAYS` | Approved positive citizen-data retention period |
| `PRIVACY_DELETION_RESPONSIBLE` | Staff role responsible for deliberate deletion |
| `BACKUP_RETENTION_DAYS` | Approved positive backup-retention period |
| `WARD_NOTIFICATION_EMAIL` | Optional private office notification recipient |
| `BACKUPS_ENABLED` | Explicit opt-in for encrypted backups and daily scheduling |
| `BACKUP_PASSWORD` | Private backup encryption password, at least 16 characters |
| `AWS_*` | Optional S3-compatible filesystem credentials |

Privacy and notification variables are installation defaults. Once saved,
**Admin → Website Settings → Citizen Connect & email** overrides them
without editing environment files.

Local mail defaults to `log`, which does not deliver email. Configure SMTP
in the operational settings, save it using your current password, then send
a test email. SMTP credentials are encrypted with `APP_KEY`, never rendered,
and preserved when the password field is blank. STARTTLS or implicit TLS is
required. The test reports transport errors; provider acceptance is not
proof of inbox delivery. Protect logs and keep citizen details and
attachment contents out of them.

## Validation

```sh
docker compose exec -T app php artisan test
docker compose exec -T app vendor/bin/pint --format agent
docker compose run --rm node run build
```

Tests use MySQL, not SQLite. `phpunit.xml` forces the isolated
`ward_portfolio_testing` database. The MySQL initialization script creates
it on the volume's **first** initialization. Tests may erase this testing
database; never point them at development or production data.

If reusing a volume created before the testing database existed, have a
database administrator execute `docker/mysql-init.sql`. Do not delete a
volume merely to create a test database.

## Content and branding

Supply the member's approved name, portrait, biography, designation,
ward, verified office contacts, and genuine published work. Empty sections
and placeholders are intentional until real content exists; the site must
not invent accomplishments or statistics.

Supply authorized party/site logos and favicon, or retain text-only
branding. Changing party settings does not rewrite profile content,
historic photos, citizen data, or semantic request-status colours.

To try a single leadership image strip, use **Admin → Website Settings →
Leadership banner**. Upload an authorized JPG/PNG/WebP (maximum 5 MB;
recommended 1600 × 220 pixels), supply its description, and save. It appears
below navigation and above the homepage hero when **Show party identity
publicly** is enabled. The strip matches the hero's outer width and rounded
corners. Desktop images use their natural aspect ratio without a height cap;
phones retain a 120-pixel height cap.
Use the recommended wide aspect ratio to fill the strip; taller artwork
leaves side space rather than cropping portraits or embedded text.
The full image scales without cropping on mobile;
avoid small embedded text. Replace or remove it independently of the member
portrait and hero background. Individual leader management is not included.

Manage the homepage banner under **Admin → Member Profile → Homepage
banner**. Upload an approved JPG/PNG/WebP (maximum 5 MB; recommended
1920 × 900 pixels) and provide an image description. The image is cropped
responsively behind the introduction, so avoid embedded text. Preview,
replace, or remove it independently of the portrait. Without an image,
the modern hero uses an abstract neighbourhood illustration. A saved
banner also supplies the homepage's social-sharing preview image.

Saving content does not necessarily publish it. Each editor provides
**Save changes**, **Save as draft**, **Publish now**, and **Schedule**
actions, plus a staff-only private preview. Drafts remain private;
scheduled items appear only after their publication time. Expired
announcements remain hidden. Work status (for example, Completed) is
independent of publication. Past events appear on the Events page under
Past dates, not in the homepage's upcoming-events section.

Gallery uploads allow twelve images plus a cover, each up to 5 MB.
Development PHP/Nginx accept an 80 MB aggregate request so this batch fits.
Match these limits on the production server.

Citizen submissions are received by the ward office, not registered with
a municipal department. A reference number is not a public lookup token.
Citizen remarks are for staff to communicate manually in this release.

Citizen intake is deliberately closed until an administrator configures
**Citizen Connect & email**:

1. Supply the approved public privacy email, notice version, citizen and
   backup retention periods, and deletion-responsible role.
2. Read and approve the actual privacy notice; do not approve draft wording.
3. Explicitly enable intake and save. `/citizen-request` now shows the form.
   Pause intake using the same setting without deleting previous requests.

No positive retention period or approval is invented automatically.
Citizens must accept the currently displayed notice version; an older open
form must be refreshed if that version changes. Admins can permanently
delete a request through a confirmed, typed-reference workflow; staff must
carry out the approved retention procedure and account for retained backups.
Citizen-data deletion is not automatic.

After changing environment configuration in a cached deployment, rebuild
the configuration cache and restart queue workers.

## Delivered phases and verification

| Phase | Implemented |
| --- | --- |
| Foundation | Docker/MySQL, Fortify login, admin/assistant account management, password recovery, editable member profile, independent configurable party branding |
| Portfolio | Public lists/details and admin CRUD, explicit draft/publish/schedule actions, private previews, albums, media, contacts |
| Citizen Connect | Admin-configurable intake/privacy/SMTP, three submission types, versioned consent, throttling/honeypot, private attachments, history, staff notes, optional notification |
| Launch preparation | Metadata/sharing, sitemap/robots, English/Hindi interface, responsive layouts, audit records, encrypted backup/restore tooling and setup instructions |

Database migrations create the Laravel authentication/session/cache/queue
tables and portfolio/profile/settings/content/media/request/history/audit
tables. No real member profile, sample projects, or login accounts are seeded.
Public routes include `/`, `/about`, `/my-work`, `/events`,
`/announcements`, `/gallery`, `/contact`, `/citizen-request`, `/privacy`,
and `/sitemap.xml`. Admin modules are under `/admin`.

Validated in Docker with MySQL: automated feature/unit tests, production
Vite asset build, Blade compilation, PHP formatting, migrations, healthy
services, and desktop/mobile navigation. A 375px mobile viewport had no
horizontal overflow.

Launch still requires approved member content/assets and privacy policy,
production HTTPS/SMTP configuration, and a verified off-host recovery
procedure. The English/Hindi interface does not automatically translate
owner-entered biographies, articles, captions, or contact details. Deployment,
off-host backup storage, and live notification delivery are not claimed as
completed.

## Production and handover

For the shared Oracle server, follow the [deployment guide](docs/DEPLOYMENT.md).
The repository-root `deploy.sh` handles subsequent deployments, including a
required encrypted backup, app-specific maintenance/worker control, locked
dependency installation, migrations, asset builds and an HTTPS health check.
It can be invoked over SSH from CI after tests pass.

Use a maintained VPS with Nginx, PHP-FPM, MySQL, and HTTPS. The development
Compose configuration is not hardened for Internet exposure.

Before deployment:

- Configure production secrets, HTTPS URL, `APP_ENV=production`,
  `APP_DEBUG=false`, secure cookies, and trusted proxies as needed.
- Install locked production dependencies with
  `composer install --no-dev --optimize-autoloader`; build assets using
  `npm ci && npm run build`.
- Point the web root only at `public/`; deny dotfiles and arbitrary PHP.
- Grant write access only where needed, including `storage/` and
  `bootstrap/cache/`. Never serve private citizen attachments.
- Run migrations with a verified backup, create the public storage link,
  and cache configuration/views using Laravel deployment commands.
- Supervise `php artisan queue:work` when enabling queued notifications
  or processing jobs; restart workers after deployment.
- Configure and verify real SMTP delivery if notifications are enabled.
- Approve the privacy notice/version/contact, retention/deletion
  responsibility, and backup-retention period. Do not launch citizen intake
  with placeholder privacy wording.
- Check applicable Indian data-protection/election obligations at deployment;
  software defaults are not legal approval.
- Verify admin access, assistant restrictions, mobile navigation, uploads,
  unpublished-content exclusion, request intake/history, HTTPS, sitemap,
  canonical URLs, and social-sharing previews.
- Record admin handover, operational owners, backup locations, restore
  access, and a tested recovery procedure.

## Backup and restore

Backups contain private citizen data. They are AES-256-encrypted ZIP files
with SHA-256 manifests, stored only in `storage/app/private/backups` with
restricted permissions. SQL, public media, and private citizen attachments
are included; existing backups, application secrets, and unrelated private
files are excluded. Never commit archives or place them in public storage.

Set `BACKUPS_ENABLED=true` and a private, random `BACKUP_PASSWORD` of at
least 16 characters in the protected environment. Keep the password,
matching `APP_KEY`, and environment configuration securely and separately.
Retention uses the owner-approved backup period from Citizen Connect
settings; no automatic deletion period is invented. Keep a separately
managed encrypted off-host copy with the same approved retention.

For an exact database/media snapshot, stop all other writers and workers,
then run:

```sh
docker compose exec -T app php artisan down --no-interaction &&
docker compose exec -T app php artisan portfolio:backup --require-maintenance --no-interaction &&
docker compose exec -T app php artisan up --no-interaction
```

The command prints the archive filename only after encryption and checksum
verification. On failure, investigate before leaving maintenance mode.
Without `--require-maintenance`, online backup is permitted with an explicit
warning: SQL/media are not an atomic snapshot if content changes mid-backup.

Replace `FILENAME_FROM_BACKUP_OUTPUT` below with the printed filename, not
an arbitrary path:

```sh
docker compose exec -T app php artisan portfolio:backup --verify=FILENAME_FROM_BACKUP_OUTPUT --no-interaction
docker compose exec -T app php artisan portfolio:restore FILENAME_FROM_BACKUP_OUTPUT --no-interaction
```

Both operations above verify only; they do not overwrite data. A real drill
requires stopping test runners and explicitly acknowledging replacement of
the isolated testing database:

```sh
docker compose exec -T app php artisan portfolio:restore-check FILENAME_FROM_BACKUP_OUTPUT --confirm-testing-overwrite --no-interaction
```

The drill can target **only** `ward_portfolio_testing`; media are decrypted
and verified in a private temporary directory, never restored over live
files. Do not run MySQL tests concurrently. Automated tests also exercise
an actual MySQL dump/restore round-trip using synthetic data.

Actual live restoration requires maintenance mode, stopped writers/workers,
`portfolio:restore FILENAME_FROM_BACKUP_OUTPUT --execute
--confirm=RESTORE:ward_portfolio`, and a trusted installation-owned archive.
Maintenance remains enabled afterwards. Verify records, login, public pages,
file permissions, and authorized/private attachment access before running
`php artisan up`. Failed SQL or media replacement may require operator
recovery; never bring a partially restored site online.

### Optional Docker scheduling

```sh
docker compose --profile operations up -d --build scheduler
docker compose exec -T app php artisan schedule:list --no-interaction
docker compose logs --tail=40 scheduler
```

Daily online backups run only when explicitly enabled, an encryption
password exists, and approved positive retention is available. These do not
replace a quiesced consistency drill or off-host recovery test. In
production, supervise Laravel's scheduler or use its standard cron setup.

Operations use an atomic lock directory at
`storage/app/private/backups/.operations.lock`. After an interrupted process,
stop the scheduler and every backup/restore process, inspect retained
`.work-*` recovery directories, and only then remove the empty lock with
`rmdir storage/app/private/backups/.operations.lock`. Never unlock an active
operation or delete retained recovery files blindly.
