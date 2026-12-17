# Mini ERP — BrightLine Manufacturing

A small, working ERP for a fictional electronics factory. Laravel 12 + MySQL
(or SQLite for a quick local check). Five screens: Dashboard, Inventory,
Work Orders, Orders, BOM — plus Material Orders and a stock-movement ledger.

**Company name is fictional on purpose** (BrightLine Manufacturing). It is not
Printech / 恒通, and no real company branding is used anywhere.

## What it does, in one line

Order reserves stock → Start allocates parts → Complete makes finished stock
→ Ship sends it out → Receive adds materials back in.

## Rules (all enforced in `app/Services/StockService.php`)

- **Order reserves stock.** Creating a sales order reserves the finished
  goods; Inventory shows Reserved vs Available.
- **Start is disabled when materials are short**, with an alert listing
  need / available / short and an Order shortcut. Ordering alone does not
  re-enable it — the material must be received first.
- **Complete is disabled too when materials are short** (same check as
  Start). Completing deducts BOM parts for the full quantity
  (good + defective) minus already-issued units, adds good units to
  finished stock, and never sets an order to Shipped.
- **Ship defaults to the remaining quantity**, allows partial shipment
  (rest stays as backorder), blocks over-shipping, and only reduces
  finished stock when goods leave.
- **Order Materials never raises stock** — stock rises only on Receive.
- Every stock change writes a line to the stock-movement ledger.

## Seed data (lite, 14 inventory items)

- Finished: Membrane Keypad MK-001 (1,200), FPC FPC-002 (850),
  Medical Electrode Pad MED-003 (180)
- Parts: Panel, Conductive Rubber Key, Polyimide Film, Copper Foil,
  Hydrogel Sheet, Snap Connector, Tape, Air-filled Bag
- Boxes No.1–No.3 only (No.4–No.7 were unused in every BOM, so removed)
- BOMs: Membrane Keypad NT$148, FPC NT$48, Medical Electrode Pad NT$50
- Orders total NT$260,200 (SO-2081 / SO-2080 / SO-2079)
- Work orders: WO-1042 (in progress, 390 good / 10 defective of 500),
  WO-1041 (pending, FPC x300 — Tape short 160, so Start is disabled),
  WO-1040 (completed)

## Logins (seeded)

| User | Email | Password | Access |
|---|---|---|---|
| Admin | admin@brightline.example | admin1234 | Full — can change everything |
| Demo | demo@brightline.example | demo1234 | Read-only — can look, cannot change |

**Change both passwords before any public hosting.**

## Check / update PHP, Composer, and Laravel (if necessary)

This project needs **PHP 8.2 or newer** and **Composer 2**. Laravel 12 is
pinned in `composer.json` (`laravel/framework: ^12.0`), so a plain
`composer update` will stay on Laravel 12 — it will not jump to a new
major version on its own.

Check what you have first:

```bash
php -v
composer -V
php artisan --version
```

### If PHP is too old (below 8.2)

Update PHP first, then re-run `composer install`:

- **Windows:** download the latest PHP 8.3/8.4 zip from php.net, or
  `winget install PHP.PHP.8.3` (then add it to PATH and restart your
  terminal). If you use XAMPP, install a newer XAMPP that ships PHP 8.2+.
- **macOS:** `brew install php` (or `brew upgrade php`).
- **Linux:** use your distro's PHP 8.2+ package, e.g.
  `sudo apt install php8.3 php8.3-cli php8.3-mbstring php8.3-sqlite3 php8.3-xml php8.3-curl php8.3-zip`.

Then verify with `php -v` and re-run `composer install`.

### If Composer is outdated

```bash
composer self-update
composer -V
```

### If you want the latest Laravel 12 patch updates

```bash
composer update laravel/framework
php artisan test --filter MiniErpFlowTest
```

That only updates within Laravel 12. Do **not** run a major-version
upgrade (e.g. to Laravel 13) without checking the upgrade guide first —
major upgrades can break the app. If `composer install` ever fails on
version errors, run `composer update` once and then re-run the tests.

## Run it on your PC (quickest — SQLite, no MySQL needed)

```bash
cd mini-erp-laravel
composer install
cp .env.example .env
php artisan key:generate
# .env already points at SQLite (database/database.sqlite, seeded)
php artisan migrate:fresh --seed
php artisan serve
# open http://127.0.0.1:8000 — log in as admin@brightline.example / admin1234
```

A seeded `database/database.sqlite` is included in this folder, so after
`composer install` you can also just run `php artisan serve` directly.
(If you clone this from git instead, the sqlite file is not committed —
run `php artisan migrate:fresh --seed` once to create it.)

## Run it with MySQL (for Namecheap / production-like)

In `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mini_erp
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

Then `php artisan migrate:fresh --seed` and point the web server at
`public/` (see "Deploy on Namecheap" below).

## Tests

```bash
php artisan test --filter MiniErpFlowTest
# 10 tests, 48 assertions — seed counts, BOM tracking, WO-1041 Tape
# shortage (need 300 / available 140 / short 160), WO-1042 completion
# math, ship partial + over-ship block, order-then-receive, all screens
# load, demo account read-only, login page loads.
```

## Deploy on Namecheap (loki does this himself — NOT done yet)

1. Push this folder to a GitHub repo, or zip it and upload it.
2. On Namecheap cPanel, create a subdomain (e.g. `erp.yourdomain.com`)
   and a MySQL database + user.
3. Upload the code, set the subdomain document root to the project's
   `public/` folder.
4. Copy `.env.example` to `.env`, fill in the MySQL details and
   `APP_URL=https://erp.yourdomain.com`, run
   `php artisan key:generate`, `php artisan migrate:fresh --seed`,
   `php artisan config:cache`.
5. Log in as admin, change both passwords, and check every screen.
6. The demo account (`demo@brightline.example` / `demo1234`) is
   read-only by design — safe to share with employers.

## Design / accessibility

Soft warm theme: warm background #F7F3EC, white cards with soft shadows and
rounded corners, dark-navy sidebar with gold icons. Simple high-contrast
palette (near-black text #111, dark-blue primary #1d4ed8, dark-navy header).
No low-contrast grey text. Dashboard has colour-coded KPI cards with inline
SVG icons (blue clipboard, amber warning, green truck, teal check) and a
weekly production bar chart built from live work-order data with plain CSS —
no chart library, no external icon CDN. Tables are zebra-striped with sticky
headers, and Inventory shows a stock-level bar (stock vs 2× minimum).
English on top, small Chinese below — only on tabs and topics
(Dashboard / 儀表板, Inventory / 庫存, Work Orders / 製令,
Orders / 訂單, BOM / 料表, Material Orders / 採購單). Everything else
is English only. Plain CSS in `public/css/app.css` — no build step.

## Project layout

- `app/Models/` — Item, WorkOrder, Order, Bom, BomItem, StockMovement,
  MaterialOrder, User
- `app/Services/StockService.php` — all stock rules + ledger writes
- `app/Http/Controllers/` — one controller per screen + AuthController
- `app/Http/Middleware/DemoReadOnly.php` — demo account cannot change data
- `database/migrations/` — 7 tables (6 ERP tables + users)
- `database/seeders/` — the 14 items, 3 BOMs, 3 work orders, 3 orders,
  1 material order, 2 users
- `resources/views/` — Blade screens (5 ERP screens + login)
- `tests/Feature/MiniErpFlowTest.php` — flow tests
