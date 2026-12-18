# Starting Gifts of Loves

How to start the shop on a developer machine. For what the app does, see [README.md](README.md). For the full plan, see [ARCHITECTURE.md](ARCHITECTURE.md).

## Every day: start the app

Run these from the project folder as your **normal user, not root**:

```bash
cd /var/www/html/Gifts-of-Loves
php artisan serve
```

Then open:

| What | Address | Sign in with |
|---|---|---|
| Shop | http://localhost:8000 | A demo customer, e.g. `tanay.sathe0@example.com` / `password`, or register a new one |
| Admin panel | http://localhost:8000/admin | `admin@giftsofloves.in` / `ChangeMe@123` (from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`) |
| Rider app | http://localhost:8000/rider | A rider's mobile number, e.g. `9842012345`, with password `password` |

Other demo admin accounts: `manager@giftsofloves.in` (Manager) and `orders@giftsofloves.in` (Order Staff), both with password `password`.

The server keeps running until you press `Ctrl+C` or close the terminal.

### Optional: background workers

Run each one in its own terminal, and only when you need it:

```bash
php artisan queue:work      # sends emails and resizes product images
php artisan schedule:work   # releases unpaid orders after 30 minutes; sends birthday wishes at 9 AM
npm run dev                 # reloads CSS/JS changes in the browser while you edit
```

If `queue:work` isn't running, emails wait in the queue. Once it runs, they're written to `storage/logs/laravel.log` and not actually sent (`MAIL_MAILER=log`).

### How things work locally

- **Payment:** with no Razorpay keys in `.env`, checkout shows a demo payment button that marks the order paid. No real payment happens.
- **Sign-up and password-reset codes:** the one-time code appears on the verification page itself, so no email is needed.
- **Rider test data:** `php artisan demo:rider-day` creates sample orders due for delivery today for each rider. Add a mobile number to do it for one rider only.

## After pulling new code

Run this when someone has pushed changes (new migrations, new packages, new styles):

```bash
git pull
composer install
php artisan migrate
npm install && npm run build
php artisan optimize:clear
php artisan serve
```

To back up the database first: `cp database/database.sqlite database/database.sqlite.bak`

## First-time setup on a new machine

Needs PHP 8.3 or newer with the extensions `intl`, `gd`, `zip`, `mbstring`, `fileinfo` and `pdo_sqlite` (or `pdo_mysql`), plus Composer and Node 20+.

On Ubuntu (adjust `8.5` to your PHP version):

```bash
sudo apt install composer php8.5-intl php8.5-gd php8.5-zip php8.5-mbstring php8.5-sqlite3
```

Then, in the project folder:

```bash
composer install
cp .env.example .env
sed -i -e 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/' -e 's/^DB_DATABASE=/#DB_DATABASE=/' .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed      # with APP_ENV=local this also adds demo products, orders, staff and riders
php artisan storage:link
npm install && npm run build
php artisan serve
```

You must comment out `DB_DATABASE`. With SQLite, Laravel treats that value as the database file path. With the line commented out, it uses `database/database.sqlite`.

Before anyone else can reach the site, **change the admin password** in `.env` or in the admin panel.

### Using MySQL instead of SQLite

```sql
-- run inside: sudo mysql
CREATE DATABASE gifts_of_loves;
CREATE USER 'gifts'@'localhost' IDENTIFIED BY 'choose-a-password';
GRANT ALL ON gifts_of_loves.* TO 'gifts'@'localhost';
```

In `.env`, set `DB_CONNECTION=mysql`, uncomment `DB_DATABASE=gifts_of_loves`, and set `DB_USERNAME` and `DB_PASSWORD`. Then run `php artisan migrate --seed`.

## When something goes wrong

| Symptom | Cause | Fix |
|---|---|---|
| "attempt to write a readonly database", "Permission denied", or failing logins and uploads | Files in the folder are owned by root. This happens after running `git pull`, `artisan` or `npm` as root or with `sudo` | `sudo chown -R $USER:$USER /var/www/html/Gifts-of-Loves`, then stop running those commands as root |
| An error like `Undefined property ... discount_percent`, or another missing-column error | New code arrived without its migrations | `php artisan migrate` |
| Pages look unstyled or outdated | Assets weren't rebuilt after a change | `npm run build` (or keep `npm run dev` running) |
| `Address already in use` on port 8000 | A server is already running | Use that one, or run `php artisan serve --port=8001` |
| `The [public/storage] link already exists` | Harmless; the link is already set up | Nothing to do |
| A page shows a server error | See the newest entry at the bottom of the log | `tail -50 storage/logs/laravel.log` |
| `fatal: detected dubious ownership` from git | The folder is owned by a different user than you | Fix ownership as above, or `git config --global --add safe.directory /var/www/html/Gifts-of-Loves` |

## Checking that everything works

```bash
php artisan test            # opens every admin page as each staff role
php artisan migrate:status  # every row should say "Ran"
```
