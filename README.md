# Meklti (ماكلتي) — Digital QR menu platform

**Your restaurant, one scan away.**

Meklti is a digital restaurant management and QR-menu platform built for restaurant owners in Tunisia. Owners register through an invitation link, set up their restaurant with a step-by-step wizard, manage a digital menu, and automatically receive a unique restaurant URL (`/r/le-gourmet`) plus a printable, permanent QR code. Customers scan and view the menu — no app, no account.

## Requirements

- PHP **8.2+** (8.4 recommended) with the following extensions:
  - `gd` (QR PNG rendering)
  - `fileinfo` (upload MIME verification)
  - `session`, `json`, `mbstring` (standard)
- Apache with `mod_rewrite` **or** nginx
- Any OS (Linux, Windows, macOS) — no Node.js, no Composer
- MySQL/MariaDB **5.7+** (JSON column support) with the `pdo_mysql` PHP extension

## Database

The app stores data in MySQL/MariaDB. It auto-detects its environment:

- **DDEV (local dev)** — uses DDEV's standard `db`/`db` credentials automatically.
- **Any other server (production)** — uses the production credentials below. Deploy with the docroot at the project root (the included `.htaccess` handles routing).

| Setting | Value |
|---------|-------|
| host    | `localhost` |
| port    | `3306` |
| name    | `mekltitn_db` |
| user    | `mekltitn_db` |
| pass    | *(set in `app/Services/Database.php` or via `PROD_DB_PASSWORD` env var)* |

Create the tables once after deployment:

```bash
php scripts/import-schema.php   # idempotent, safe to re-run
```

## Project structure

```
meklti/
├── config/          # app config, paths, constants
├── app/
│   ├── Controllers/ # HTTP controllers
│   ├── Services/    # JsonStorage, auth, menu, restaurant, QR, uploads, i18n
│   ├── Middleware/  # auth, admin, CSRF
│   └── Helpers/     # url, validation, response, view helpers
├── public/          # WEB ROOT (only directory the web server exposes)
│   ├── index.php    # front controller / router
│   ├── setup.php    # one-time admin setup
│   ├── assets/      # css, js, images
│   └── uploads/     # logos, covers, menu images, generated QR codes
├── views/           # PHP templates (layouts, partials, pages)
├── storage/         # JSON database (NEVER web-accessible)
├── locales/         # en.json, fr.json, ar.json translations
└── vendor/qrcode/   # standalone QR encoder (no Composer)
```

`public/` must be the web server document root. Everything else (especially `storage/`) must stay outside it — server rules below also block direct access as a second layer.

## Local installation (DDEV)

This repository ships with a `.ddev` configuration (nginx-fpm, PHP 8.4):

```bash
ddev start
ddev exec php public/setup.php "Admin" admin@example.com "StrongPass123"
# open https://meklti.ddev.site
```

## Local installation (PHP built-in server)

```bash
php -S localhost:8000 -t public
# then run the admin setup:
php public/setup.php "Admin" admin@example.com "StrongPass123"
# open http://localhost:8000
```

Note: the built-in server does not rewrite URLs. Routes like `/dashboard` map to
`/index.php` via the built-in router only if you pass a router script. Prefer
Apache/nginx, or use `php -S localhost:8000 -t public public/router.php` (a tiny
router shim is acceptable in development).

## Apache configuration

Point the document root at `public/`. `mod_rewrite` must be enabled; the included
`public/.htaccess` routes all requests through `index.php`. If the project root
(not `public/`) is the docroot, the root `.htaccess` denies access to `storage/`,
`config/`, `app/`, `views/`, `locales/` and `vendor/`, and all `.json` files.

```apache
<VirtualHost *:80>
    DocumentRoot /var/www/meklti/public
    <Directory /var/www/meklti/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## Nginx configuration

```nginx
server {
    listen 80;
    server_name meklti.test;
    root /var/www/meklti/public;
    index index.php;

    location ~ ^/(storage|config|app|views|locales|vendor)/ { return 404; }
    location ~ /\.json { return 404; }

    location / { try_files $uri /index.php$is_args$args; }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
}
```

A DDEV override is included at `.ddev/nginx/meklti-nginx.conf`.

## Initial administrator setup

1. Open `https://your-domain/setup.php` in the browser **or** run the CLI command.
2. Create the admin account (name, email, password ≥ 8 chars).
3. `/setup.php` locks itself permanently once an admin exists — the password is never hardcoded.

The admin then creates invitation links in **Admin → Invitations** and sends each
link to a restaurant owner.

## JSON storage permissions

Data lives in `storage/*.json`:

```bash
chmod -R 775 storage
chown -R www-data:www-data storage   # or your PHP-FPM user
```

Writes are atomic (temp file + `rename`) and guarded with `flock()`. Corrupt files
are backed up (`.corrupt.*.bak`) and reset rather than crashing the app.

## Upload directory permissions

```bash
chmod -R 775 public/uploads
chown -R www-data:www-data public/uploads
```

Only JPEG/PNG/WebP up to 4 MB are accepted; MIME type is verified from file
content (`finfo` + `getimagesize`), filenames are randomized, and uploaded files
are never executed.

## URL rewriting

All dynamic routes are handled by `public/index.php`:

- Public: `/`, `/about`, `/contact`, `/login`, `/register?token=…`, `/r/{slug}`
- Owner: `/dashboard`, `/dashboard/restaurant|menu|hours|qr|appearance|settings`, `/onboarding/…`
- Admin: `/admin`, `/admin/restaurants|users|invitations|settings`

If you move the app into a subfolder, keep `public/` as the exposed folder and
Apache/nginx rules will still resolve the routes; the base URL is auto-detected.

## Running the project

1. Start the web server (see above).
2. Run `setup.php` once to create the admin.
3. Log in as admin → create an invitation → copy the generated link.
4. The owner opens the link, registers, and completes the 6-step onboarding wizard.
5. The owner downloads the QR code (`PNG`/`SVG`/print) from the dashboard.
6. Customers scan the QR and see the public menu at `/r/{slug}`.

## Deploying to shared PHP hosting

1. Upload the whole project so that `public/` is the domain's document root
   (or upload everything and point the hosting panel's docroot to `public/`).
2. If the docroot cannot be changed, use the root `.htaccess` (included) which
   blocks `storage/`, `config/`, `app/`, `views/`, `locales/`, `vendor/` and `*.json`.
3. Apply the permissions from the two sections above (`storage/`, `public/uploads/`).
4. Ensure PHP ≥ 8.2 with `gd` and `fileinfo` enabled (standard on most hosts).
5. Visit `/setup.php`, create the admin account, then delete is unnecessary —
   the page self-locks, but you may delete `public/setup.php` after setup if you wish.
6. Enable HTTPS (Let's Encrypt). Session cookies are marked `Secure` automatically
   when the app detects HTTPS.

## Multilingual

Interface languages: **Tunisian Arabic (RTL)** by default, with **French** and **English** available — switchable via
the header selector, stored per user in the session/cookie. Translation files:
`locales/{fr,en,ar}.json`. Each restaurant also chooses its public page language
(Arabic pages render RTL with the Tajawal font).

## Security notes

- `password_hash()` / `password_verify()` (bcrypt), transparent rehashing.
- Secure session cookies (`HttpOnly`, `SameSite=Lax`, `Secure` under HTTPS),
  session ID regeneration on login, idle timeout.
- CSRF token on every POST (forms + AJAX).
- Login rate limiting per email per session.
- Server-side ownership checks everywhere: an owner can never touch another
  restaurant's categories, items or profile.
- Uploads validated by real MIME type, random names, no execution.
- `storage/` is outside the web root; server rules deny direct access.

## Backup

Back up the entire `storage/` directory (that is the whole database) plus
`public/uploads/` (images and QR codes).
