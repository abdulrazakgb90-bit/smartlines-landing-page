# دليل النشر / Deployment guide: SmartLines

This guide only describes what to do. Nothing in the repository deploys by itself.
Commands marked `(server)` run on the production server, as the app user (not root).

Contents: [1. Requirements](#1-server-requirements) · [2. Environment file](#2-environment-file-env) · [3. First deployment](#3-first-deployment) · [4. Web server](#4-web-server) · [5. Queue worker](#5-queue-worker) · [6. Scheduler](#6-scheduler) · [7. SSR process](#7-ssr-process) · [8. Updating](#8-updating-a-running-site) · [9. Backups](#9-backups) · [10. Smoke test](#10-smoke-test-after-every-deploy) · [11. Placeholder checklist (PRD section 10)](#11-placeholder-content-checklist-prd-section-10)

---

## 1. Server requirements

| Part | Requirement | Why |
|---|---|---|
| OS | Linux (Ubuntu LTS or similar) with HTTPS (a valid certificate) | HSTS, secure cookies and passkeys all assume HTTPS |
| PHP | 8.3 or newer, with `php-fpm` | `composer.json` requires `^8.3` |
| PHP extensions | `pdo_mysql`, `mbstring`, `xml`/`dom`/`libxml`, `gd` **with WebP support**, `exif`, `fileinfo`, `openssl`, `curl`, `zip`, `bcmath`, `intl`, `tokenizer`, `ctype` | `gd` + `imagewebp` re-encode uploads (`MediaStore`); `dom` powers the HTML sanitiser; `exif` fixes phone-photo rotation |
| PHP settings | `memory_limit` 256M or more (uploads raise it to 512M for one request), `upload_max_filesize` 8M, `post_max_size` 64M (a batch is up to 10 images of 5 MB), `max_execution_time` 60 | Upload limits are in `MediaUploadRequest` |
| Database | MySQL 8 | PRD section 2 |
| Node.js | A current LTS release, with npm | Builds the front end and runs the SSR process. Check the version your build machine uses and use the same one on the server |
| Composer | 2.x | |
| Web server | Nginx (recommended) or Apache, document root = `public/` | |
| Process manager | Supervisor or systemd | Keeps the queue worker and the SSR process alive |
| Mail | An SMTP account (or provider) | New-lead notifications and password reset |
| Disk | Room for `storage/app/public` (images, 4 sizes each) plus backups | |
| Memory | 1 GB minimum; 2 GB comfortable (PHP-FPM + MySQL + Node SSR + queue worker) | |

Build machine: `npm run build` runs the Wayfinder plugin, which calls `php artisan`, so **PHP and `vendor/` must exist wherever you build**. Easiest is to build on the server itself, or in CI after `composer install`.

---

## 2. Environment file (`.env`)

Create it on the server only. Never commit it, and keep a copy in your password manager (it holds `APP_KEY`, which cannot be regenerated without logging everyone out and invalidating encrypted data such as 2FA secrets).

Start from `.env.example` and set at least:

```dotenv
APP_NAME=SmartLines
APP_ENV=production
APP_DEBUG=false
APP_KEY=                      # php artisan key:generate (first deploy only)
APP_URL=https://your-domain  # exact public address, https. Passkeys use its host

APP_TIMEZONE=Asia/Riyadh
APP_LOCALE=ar
APP_FALLBACK_LOCALE=ar

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartlines
DB_USERNAME=smartlines        # a dedicated user, not root
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true          # optional but recommended
SESSION_DOMAIN=null

QUEUE_CONNECTION=database     # lead notification emails are queued
CACHE_STORE=database
FILESYSTEM_DISK=local         # media uses the "public" disk (storage/app/public)

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@your-domain"   # not info@example.com
MAIL_FROM_NAME="${APP_NAME}"

INERTIA_SSR_ENABLED=true
INERTIA_SSR_URL=http://127.0.0.1:13714
VITE_APP_NAME="${APP_NAME}"
```

`.env` must be readable only by the app user (`chmod 600 .env`).

---

## 3. First deployment

### 3.1 Database
```sql
CREATE DATABASE smartlines CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'smartlines'@'localhost' IDENTIFIED BY '...';
GRANT ALL PRIVILEGES ON smartlines.* TO 'smartlines'@'localhost';
```

### 3.2 Code and dependencies `(server)`
```bash
cd /var/www/smartlines              # put the code here (git clone, rsync or a release archive)
composer install --no-dev --optimize-autoloader
npm ci
npm run build:ssr                   # builds public/build AND bootstrap/ssr/ssr.mjs
```

### 3.3 Application setup `(server)`
```bash
cp .env.example .env                # then edit it (section 2)
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force         # FIRST DEPLOY ONLY, see the warning below
php artisan storage:link
php artisan app:create-admin        # asks for the password interactively
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
```

> **Warning: run `db:seed` once, never again on a live site.** The seeders use `updateOrCreate` / `Setting::put`, so running them again overwrites settings, page blocks, works and clients with the reference text and loses what the team edited. For later deployments only `migrate --force` runs.

### 3.4 Permissions
The web/PHP user must be able to write `storage/` and `bootstrap/cache/`. Nothing else in the code tree should be writable by it.
```bash
chown -R deploy:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
```

### 3.5 First login
Open `https://your-domain/login`, sign in with the admin you created. Two-factor authentication is optional. It is recommended for admins: Settings → Security, scan the QR code, confirm the code and **store the recovery codes somewhere safe**.

Then continue with sections 4 to 7 and the checklist in section 11.

---

## 4. Web server

Nginx example (adjust paths, PHP socket and domain):

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain;
    root /var/www/smartlines/public;
    index index.php;
    charset utf-8;

    client_max_body_size 64M;               # matches post_max_size

    location / { try_files $uri $uri/ /index.php?$query_string; }

    # Static files are served by Nginx, not Laravel, so they need their own headers.
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        add_header X-Content-Type-Options "nosniff" always;
    }
    location /storage/ {
        expires 30d;
        add_header X-Content-Type-Options "nosniff" always;
        location ~ \.php$ { return 404; }   # never execute anything inside uploads
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known) { deny all; }
}
server { listen 80; server_name your-domain; return 301 https://$host$request_uri; }
```

Laravel itself sends the CSP, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` and HSTS (see `app/Http/Middleware/SecurityHeaders.php`). If a CDN or proxy sits in front, make sure it passes them through and sends `X-Forwarded-Proto` so Laravel knows the request is HTTPS (otherwise HSTS is not sent).

---

## 5. Queue worker

New-lead emails (`NewLeadNotification`) are queued. Without a worker, **contact-form submissions are saved but the team is never emailed**.

Supervisor (`/etc/supervisor/conf.d/smartlines-queue.conf`):
```ini
[program:smartlines-queue]
command=php /var/www/smartlines/artisan queue:work --sleep=3 --tries=3 --max-time=3600
directory=/var/www/smartlines
user=deploy
autostart=true
autorestart=true
stopasgroup=true
stopwaitsecs=3600
numprocs=1
redirect_stderr=true
stdout_logfile=/var/log/smartlines-queue.log
```
```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status
```

- After every deploy run `php artisan queue:restart` (workers keep old code in memory otherwise).
- Failed jobs: `php artisan queue:failed`, retry with `php artisan queue:retry all`. Check this after changing mail settings.
- To test: submit the contact form, then look at the `jobs` table (should empty within seconds) and the recipient inbox.

---

## 6. Scheduler

The project registers **no scheduled tasks today** (`routes/console.php` only has the default `inspire` command). Scheduled articles do not need it: whether an article is live is decided when it is read (`published_at <= now`), not by a job.

Still add the standard entry so future tasks run without a new server change:
```cron
* * * * * cd /var/www/smartlines && php artisan schedule:run >> /dev/null 2>&1
```
When a task is added to the code, this guide must say what it does.

---

## 7. SSR process

Inertia SSR renders the public pages on the server so search engines and link previews get real HTML (PRD section 2). It needs a long-running Node process.

Built by `npm run build:ssr` into `bootstrap/ssr/ssr.mjs`. Supervisor:
```ini
[program:smartlines-ssr]
command=php /var/www/smartlines/artisan inertia:start-ssr
directory=/var/www/smartlines
user=deploy
autostart=true
autorestart=true
stopasgroup=true
redirect_stderr=true
stdout_logfile=/var/log/smartlines-ssr.log
```

- It listens on `127.0.0.1:13714` (`INERTIA_SSR_URL`). **Do not expose that port** in the firewall.
- If it is down the site still works (the browser renders the page), but SEO and first paint get worse, so alert on it.
- After every deploy that rebuilds the front end: `php artisan inertia:stop-ssr` (Supervisor restarts it with the new bundle).
- Check: `curl -s https://your-domain/ | grep -c "<h1"` should be 1 or more without running JavaScript.

---

## 8. Updating a running site

```bash
php artisan down --retry=60
git pull                            # or unpack the new release
composer install --no-dev --optimize-autoloader
npm ci && npm run build:ssr
php artisan migrate --force         # NOT db:seed
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan queue:restart
php artisan inertia:stop-ssr
php artisan up
```

- **Take a database backup immediately before `migrate`** (section 9.1).
- Rollback: restore the previous code and `npm run build:ssr`; if a migration must be undone, restore the database backup (do not use `migrate:rollback` blindly on production data).
- `config:cache` means `.env` is only read at that moment: after editing `.env`, run `php artisan config:cache` again.

---

## 9. Backups

What must be saved: **the database**, **uploaded media**, and **`.env`**. Everything else comes from the code.

### 9.1 Database
Daily at night, kept 14 days locally and copied off the server:
```bash
#!/bin/bash
# /usr/local/bin/smartlines-db-backup.sh  (credentials in ~/.my.cnf, mode 600, not on the command line)
set -euo pipefail
STAMP=$(date +%F_%H%M)
DIR=/var/backups/smartlines
mkdir -p "$DIR"
mysqldump --single-transaction --quick --routines --default-character-set=utf8mb4 \
  --ignore-table=smartlines.sessions --ignore-table=smartlines.cache --ignore-table=smartlines.cache_locks \
  smartlines | gzip > "$DIR/db_$STAMP.sql.gz"
find "$DIR" -name 'db_*.sql.gz' -mtime +14 -delete
```
```cron
30 2 * * * /usr/local/bin/smartlines-db-backup.sh
```
`sessions` and `cache` are left out on purpose (they are disposable). It contains personal data (leads), so the backup files are `chmod 600`, and the off-server copy must be encrypted.

### 9.2 Media
Uploads live in `storage/app/public/media/YYYY/MM/<uuid>/<width>.webp` (served through the `public/storage` link). Original files are **not** kept (they are re-encoded to WebP), so these files cannot be regenerated.
```bash
# nightly, to another disk or host (rsync keeps it incremental)
rsync -a --delete /var/www/smartlines/storage/app/public/ backup-host:/backups/smartlines/public/
```
Use a provider snapshot or versioned storage as well if you can, because `--delete` mirrors an accidental deletion too.

### 9.3 Environment file
Keep a current copy of `.env` in the password manager. Without `APP_KEY` the 2FA secrets and encrypted sessions in a restored database are unreadable.

### 9.4 Restore test (do this once before launch, then every quarter)
1. On a scratch machine: `gunzip -c db_….sql.gz | mysql smartlines_restore`.
2. Copy the media folder back to `storage/app/public`, run `php artisan storage:link`.
3. Point a copy of the app at it, log in, open a page with images, open the media library.
4. Write down how long it took. A backup that was never restored is not a backup.

---

## 10. Smoke test after every deploy

- [ ] `https://your-domain/up` returns 200
- [ ] Home, `/products`, `/articles`, `/contact` open in dark and light mode and on a phone
- [ ] `curl -sI https://your-domain/` shows `Content-Security-Policy`, `X-Frame-Options`, `Strict-Transport-Security`
- [ ] Browser console: no CSP errors
- [ ] Link preview: `curl -s -A WhatsApp https://your-domain/ | grep -i 'og:'` shows `og:image` and `og:description` with the **real domain** (not `localhost`), and the `og:image` address opens in a browser. Then paste the link into a WhatsApp chat (WhatsApp caches previews: test with a fresh `?v=1` address)
- [ ] `/sitemap.xml` and `/robots.txt` answer and use the real domain
- [ ] Log in at `/login`, 2FA challenge appears, `/admin` opens
- [ ] Upload a test image in Media, then delete it
- [ ] Send the contact form (use a real phone number format): a lead appears in `/admin/leads` **and the email arrives** (proves queue + SMTP)
- [ ] `supervisorctl status` shows queue and SSR running
- [ ] Last night's backup file exists and is not empty

---

## 11. Placeholder content checklist (PRD section 10)

PRD section 10 lists content that is temporary and **must be replaced before launch**. Tick each item only after looking at the live site, not just the admin.

> **Where to edit.** Contact details are edited in the admin: **الإعدادات** (`/admin/settings`, admins only) → "بيانات التواصل" (WhatsApp number, message and button text, footer email, the email that receives new leads, address lines, social links) and "أيقونة الموقع". Pages, products, services, works, clients, articles, media and redirects have their own admin screens. Do **not** edit `database/seeders/data/reference.json` and re-seed a live site (section 3.3).

### 11.1 Items

| ✔ | Placeholder (PRD §10) | Current value | Where it lives | How to change | How to verify |
|---|---|---|---|---|---|
| ☐ | **WhatsApp number** | `966500000000` | `settings` → `contact.whatsapp_number` | الإعدادات ← بيانات التواصل. Any common format is accepted (`+966 55 123 4567`, `0551234567`, Arabic digits) and stored as digits | Click the green button on the site: WhatsApp opens the right number. Also check `contact.whatsapp_message` and `whatsapp_label` wording |
| ☐ | **Email** (shown in footer) | `info@example.com` | `settings` → `contact.email` | الإعدادات ← بيانات التواصل | Footer shows the real address and `mailto:` works |
| ☐ | **Email that receives new leads** | `info@example.com` | `settings` → `contact.recipient_email` (not shown to visitors) | الإعدادات ← بيانات التواصل | Section 10 contact-form test: the email arrives. If this is empty or wrong, leads are saved but nobody is notified |
| ☐ | **Sender address of system mail** | `info@example.com` | `.env` → `MAIL_FROM_ADDRESS` (then `config:cache`) | Edit `.env` | Test email is not marked as spam; the domain has SPF/DKIM set |
| ☐ | **Company address** | `(اكتب عنوان الشركة هنا)` (literal "write the address here") | `settings` → `contact.address` (list of lines) | الإعدادات ← بيانات التواصل | Footer and contact page show a real address; the "write here" text is gone |
| ☐ | **Social links** | all four are empty (`null`, rendered as `#`) | `settings` → `social.items[*].url` | الإعدادات ← بيانات التواصل ← روابط التواصل. An empty field hides that network's link | Each icon opens the company's real profile in a new tab; none points to `#` |
| ☐ | **Counts "+120 عميل" and "+40 مشروع"** | seeded sample numbers | The `stats` block of the home page (`clients.value`, `projects.value`) | Admin → الصفحات → الرئيسية → تحرير مرئي, edit, then **publish** | Home page "ماذا نقدم" section shows the real, approved figures. Use the "show hint" option only if it still says the numbers are illustrative |
| ☐ | **Client logos** | seeded clients flagged `is_placeholder` with no real logo | Admin → العملاء | Upload each real logo in Media, attach it, untick "placeholder"; hide or delete the sample names | The marquee shows only real clients with logos, with permission to show them |
| ☐ | **Work (portfolio) cards** | seeded works flagged `is_placeholder` | Admin → الأعمال | Replace titles, descriptions, images and links; hide or delete samples | `/works` has only real projects. Every "visit" link works |
| ☐ | **Policy pages text** (`/privacy`, `/terms`, `/usage`, `/risk`) | drafts that need legal review | Pages `privacy`, `terms`, `usage`, `risk` → `legal_text` block | Visual editor, then publish | A lawyer has approved all four texts. The contact form's consent link points to the privacy page. The footer "legal" links work |
| ☐ | **Product names** | suggested names, need approval | Admin → المنتجات (`name`, `name_latin`, summaries) | Edit each product, set the external link if it has one | Names are approved by the company; header, carousel, `/products` and each `/products/{slug}` page agree. The contact form's "interest" list shows the same names |

### 11.2 Finding what is left (run before launch)

```sql
-- still marked as placeholder:
SELECT id, title FROM works   WHERE is_placeholder = 1;
SELECT id, name  FROM clients WHERE is_placeholder = 1;

-- old values still in settings:
SELECT `group`, `key`, `value` FROM settings
 WHERE `value` LIKE '%966500000000%' OR `value` LIKE '%example.com%' OR `value` LIKE '%اكتب عنوان%';

-- social links still empty:
SELECT `value` FROM settings WHERE `group` = 'social' AND `key` = 'items';
```
Also search page content (blocks are JSON): `SELECT slug FROM pages WHERE published_blocks LIKE '%example.com%' OR published_blocks LIKE '%966500000000%';`

### 11.3 Other things to settle before launch (not in section 10, but easy to forget)

- [ ] Real SEO values: site title and description, default share image (Admin → SEO); analytics ID if wanted
- [ ] 301 redirects from any old site addresses (Admin → التحويلات)
- [ ] Every admin and editor account has 2FA set up and recovery codes stored
- [ ] The first admin's password is strong and not shared; delete any test users
- [ ] `APP_DEBUG=false`, `APP_ENV=production` confirmed on the server
- [ ] A restore test of the backup was done (section 9.4)
- [ ] `robots.txt` allows indexing on the live domain (and a staging copy, if any, does not)
