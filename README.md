<div align="center">

<img src="public/images/logo.svg" alt="GB FEVE SIMS logo" width="96" height="96" />

# GB FEVE SIMS

**Sales & Inventory Management System built for GB FEVE store — uniting Point of Sale, atomic stock deduction, and Stock-In movement tracking.**

![Stage](https://img.shields.io/badge/stage-v1.0%20MVP-2563eb)
![PHP](https://img.shields.io/badge/PHP-%5E8.0.2-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-9.x-FF2D20?logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-16.14-2563eb?logo=react&logoColor=white)
![Database](https://img.shields.io/badge/Database-SQLite%20%7C%20MySQL-0f172a)

</div>

---

## Contents

- [Purpose](#purpose)
- [Goal](#goal)
- [What's in the app](#whats-in-the-app)
- [How it works](#how-it-works)
- [Requirements](#requirements)
- [Run the project](#run-the-project)
- [Connect Database, Storage & Mail](#connect-database-storage--mail)
- [Contributing & Deploy](#contributing--deploy)
- [Repository layout](#repository-layout)
- [Brand](#brand)

---

## Purpose

Small retail stores often track products, incoming supplier deliveries, and counter sales across disconnected spreadsheets or manual logs, causing oversold items, untracked restocks, and unreliable sales totals. **GB FEVE SIMS** was created for **GB FEVE** store as an all-in-one Sales and Inventory Management System that keeps product catalogs, stock-in logs, supplier costs, and Point-of-Sale checkout in sync.

### Who it's for
- **GB FEVE store staff & cashiers** handling daily walk-in and repeat-customer counter sales.
- **Small retail store owners & inventory managers** who want a single local tool to monitor stock-ins, low-stock alerts, suppliers, and daily revenue.

### What makes it different
1. **Atomic, race-safe POS checkout:** Order creation (`OrderController@store`) runs inside a single database transaction with `lockForUpdate()` stock locks, server-side line pricing, and automatic cart clearing so concurrent sales cannot oversell stock.
2. **Full Stock-In & movement audit ledger:** Every initial stock entry, restock (`POST /admin/stocks/{stock}/restock`), manual edit adjustment, and POS sale is recorded in `stock_movements` with signed deltas, post-movement balances, unit cost, user attribution, and notes.
3. **Financial history protection:** Referential delete guards (`409 Conflict`) block deleting categories, suppliers, products, or stock records referenced by downstream inventory or past orders, preserving historical revenue integrity.

---

## Goal

- **Current stage:** `v1.0 MVP` (academic capstone project built for GB FEVE store, actively maintained for ongoing improvements; runs locally without external hosting).

| Goal | Success signal |
| --- | --- |
| Eliminate inventory drift & overselling | Zero negative stock balances; 100% of restocks, edits, and sales recorded in `stock_movements` |
| Speed up counter checkout | Single-screen POS search, cart update, and payment confirmation with automatic change calculation |
| Maintain accurate store financials | Dashboard and Orders revenue totals always reconcile against `order_items` and `payments` |

---

## What's in the app

- **Dashboard (`/admin`):** SQL-aggregated Today's Revenue, Total Revenue, Orders, Products, Customers, and Low Stock alerts (linked directly to the low-stock inventory filter).
- **Point of Sale (`/admin/cart`):** React-powered split-screen register with debounced product/barcode search, customer selection (`Walk-in Customer` or saved customer), live cart quantity controls, low-stock indicators, and payment confirmation modal with change/balance calculation.
- **Inventory & Stock-In (`/admin/stocks`):** Product/supplier stock listing with search, Low Stock filter (`?filter=low`), inline **Stock In (Restock)** modal, and per-item history links.
- **Stock-In & Movement Log (`/admin/stocks/movements`):** Filterable ledger (`Stock In`, `Stock Out`, `Adjustment`, and date range) with summary KPIs for Units In, Stock-In Value, and Units Out.
- **Orders (`/admin/orders`):** Paginated order history with date-range filtering, payment status badges (`Paid`, `Partial`, `Unpaid`, `Change Due`), remaining balance, and filtered totals.
- **Catalog & Directory CRUD:** Products (with category assignment, unique barcode, and image upload), Categories, Suppliers, and Customers (with avatar upload).
- **Store Settings (`/admin/settings`):** Configurable store name, description, currency symbol, and low-stock warning threshold.
- **Authentication:** Login, registration, email verification, and password reset flows via `laravel/ui`.

---

## How it works

GB FEVE SIMS is a server-rendered Laravel 9 monolith (`Blade` + `Bootstrap 4` + `AdminLTE 3`) with a focused React 16 component (`resources/js/components/Cart.js`) mounted on the POS page for interactive cart management over Axios JSON endpoints. All mutations route through Laravel form requests/validation and database transactions into SQLite (default) or MySQL, while product images and customer avatars persist on the `public` filesystem disk.

```mermaid
flowchart LR
    Browser["Browser (Blade UI + React 16 POS)"] -->|HTML / Axios JSON| Laravel["Laravel 9 App (Controllers, Validation, DB Transactions)"]
    Laravel -->|Eloquent / SQL| DB["Database (SQLite default / MySQL / PostgreSQL)"]
    Laravel -->|Uploads & Deletes| Disk["Public Storage (storage/app/public)"]
    Laravel -->|Password Reset| Mail["SMTP Mailer (optional)"]
```

---

## Requirements

### Local runtime

| Dependency | Version / Requirement |
| --- | --- |
| PHP | `^8.0.2` with `pdo_sqlite` (or `pdo_mysql`) |
| Composer | `2.x` |
| Node.js & npm | Required only to recompile JS/SCSS assets (Node 17+ requires `NODE_OPTIONS=--openssl-legacy-provider` for Webpack 4 / Laravel Mix 5) |
| Database | SQLite (default, zero external server) |

### Optional / self-hosted setup

| Dependency | Purpose |
| --- | --- |
| MySQL / PostgreSQL | Optional database backend (`config/database.php`) for multi-terminal LAN use |
| SMTP Mail Server | Password reset & email verification (`MAIL_*` env vars) |
| Apache / Nginx (or XAMPP/Laragon) | Optional local/LAN server pointing document root to `public/` |

### Main packages

| Package | Version | Role |
| --- | --- | --- |
| `laravel/framework` | `^9.0` | Backend framework, routing, Eloquent ORM, Blade |
| `laravel/ui` | `^3.0` | Authentication scaffolding |
| `doctrine/dbal` | `^3.3` | Schema column modifications in migrations |
| `react` / `react-dom` | `^16.14.0` | Interactive Point-of-Sale cart component |
| `bootstrap` / `admin-lte` | `^4.0.0` / `^3.0.4` | UI grid, forms, modals, and admin shell |
| `axios` / `sweetalert2` | `^0.21.2` / `^9.10.12` | XHR client and confirmation/payment dialogs |
| `laravel-mix` | `^5.0.9` | Webpack asset pipeline for JS/React and SCSS |

---

## Run the project

```bash
git clone https://github.com/Mirposhka/GB-FEVE-SIMS.git
cd GB-FEVE-SIMS
composer install
cp .env.example .env
php artisan key:generate
```

Set `ADMIN_PASSWORD` in `.env` (required by `UserSeeder`), then initialize the database, storage symlink, and server:

```bash
# Create SQLite file if using the default SQLite connection
touch database/database.sqlite

php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Default seeded admin account: `admin@mail.com` with the password set in `ADMIN_PASSWORD`.

### Commands

| Command | Purpose |
| --- | --- |
| `php artisan serve` | Start local Laravel dev server (`http://127.0.0.1:8000`) |
| `php artisan test` | Run PHPUnit unit and feature tests (uses SQLite `:memory:`) |
| `php artisan migrate --seed` | Run database migrations and seed default user & settings |
| `npm run dev` | Compile development JS/CSS assets via Laravel Mix |
| `npm run prod` | Compile minified production assets into `public/js` & `public/css` |
| `npm run watch` | Watch and recompile frontend assets on file change |

> On Node.js 17+, prefix webpack builds with `NODE_OPTIONS=--openssl-legacy-provider` (PowerShell: `$env:NODE_OPTIONS='--openssl-legacy-provider'`).

### Environment variables

| Variable | Required | Where to get / default |
| --- | --- | --- |
| `APP_NAME` | Yes | Display name before DB settings override it (default `Laravel`) |
| `APP_ENV` | Yes | `local` for dev, `production` for self-hosted production |
| `APP_KEY` | Yes | Generated via `php artisan key:generate` |
| `APP_DEBUG` | Yes | `true` locally, `false` in production |
| `APP_URL` | Yes | Base URL (e.g. `http://localhost:8000`) |
| `ADMIN_PASSWORD` | Seeding | Password for the seeded `admin@mail.com` account (`UserSeeder`) |
| `DB_CONNECTION` | Yes | `sqlite` (default) or `mysql` / `pgsql` |
| `DB_DATABASE` | Optional | Defaults to `database/database.sqlite` for SQLite, or DB name for MySQL |
| `DB_HOST` / `DB_PORT` / `DB_USERNAME` / `DB_PASSWORD` | MySQL/Postgres | Credentials from your local/LAN database server |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_ADDRESS` | Optional | SMTP credentials (e.g., Mailtrap for local testing) for password resets |

---

## Connect Database, Storage & Mail

1. **Database:** Keep `DB_CONNECTION=sqlite` (and create `database/database.sqlite`) for instant local setup, or set `DB_CONNECTION=mysql` with your `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
2. **Run migrations & seeders:**
   ```bash
   php artisan migrate --seed
   ```
   This creates all core tables (`users`, `categories`, `suppliers`, `products`, `stocks`, `stock_movements`, `customers`, `settings`, `user_cart`, `orders`, `order_items`, `payments`) and seeds `admin@mail.com` plus default settings.
3. **Public file uploads:** Run `php artisan storage:link` so product images (`storage/app/public/products`) and customer avatars (`storage/app/public/customers`) are publicly served at `/storage/...`.
4. **Password reset email (optional):** Configure `MAIL_*` in `.env` with your SMTP provider so `/password/reset` delivers reset links.

---

## Contributing & Deploy

```mermaid
flowchart LR
    Feature["feature/* branch"] -->|PR + php artisan test| Improvements["improvements"]
    Improvements -->|Review & Merge| Main["main"]
    Main -->|Pull & Migrate| Local["Local / Self-Hosted Server"]
```

1. Branch off `main` (or `improvements` for active development): `git checkout -b feat/your-change`.
2. Keep backend changes covered in `tests/Feature/` and verify with `php artisan test`.
3. If editing `resources/js/` or `resources/sass/`, recompile production assets (`npm run prod` with `NODE_OPTIONS=--openssl-legacy-provider` on Node 17+).
4. Open a Pull Request summarizing the change and verification steps.
5. On a local or LAN installation, pull `main` and run `composer install`, `php artisan migrate --force`, and `php artisan config:clear`.

---

## Repository layout

```text
GB_FEVE_SIMS/
├── app/
│   ├── Http/
│   │   ├── Controllers/     # Cart, Category, Customer, Home, Order, Product, Setting, Stock, Supplier, Auth
│   │   ├── Requests/        # CustomerStoreRequest, OrderStoreRequest, ProductStoreRequest, ProductUpdateRequest
│   │   └── Resources/       # ProductResource
│   ├── Models/              # Category, Customer, Order, OrderItem, Payment, Product, Setting, Stock, StockMovement, Supplier, User
│   ├── Providers/           # AppServiceProvider (loads DB settings), RouteServiceProvider
│   └── helpers.php          # activeSegment() nav helper
├── config/                  # Laravel config (app, database, filesystems, auth, mail)
├── database/
│   ├── migrations/          # Schema migrations including user_cart fix & stock_movements
│   └── seeders/             # DatabaseSeeder, UserSeeder, SettingsSeeder
├── public/
│   ├── css/ & js/           # Compiled Laravel Mix bundles
│   └── images/              # logo.svg, poslg.png
├── resources/
│   ├── js/                  # app.js (global delete handler + POS mount), components/Cart.js
│   ├── sass/                # _variables.scss (design tokens), app.scss
│   └── views/               # Blade templates (auth, cart, categories, customers, orders, products, settings, stock, supplier, layouts)
├── routes/                  # web.php (admin & auth routes), api.php
├── tests/                   # PHPUnit Feature (CheckoutFlowTest, ExampleTest) & Unit tests
├── composer.json
├── package.json
├── phpunit.xml
└── webpack.mix.js
```

---

## Brand

Defined in `resources/sass/_variables.scss` and `resources/sass/app.scss`:

| Token | Hex | Usage |
| --- | --- | --- |
| Primary Accent | `#2563eb` | Primary CTAs, active navigation item, POS prices & focus rings |
| Sidebar / Ink Dark | `#0f172a` | Sidebar surface, primary headings & body text |
| Canvas Surface | `#f8fafc` | Page background & subtle table headers |
| Border | `#e2e8f0` | Card and table hairline dividers |
| Secondary / Muted | `#64748b` | Labels, metadata, secondary controls |
| Success | `#16a34a` | Paid status, Stock-In deltas, active badges |
| Warning | `#d97706` | Low-stock threshold alerts, partial payment |
| Danger | `#dc2626` | Destructive actions, out-of-stock, unpaid status |

**Assets:**
- `public/images/logo.svg` — Primary store/POS/IMS vector logo (used in README hero and admin sidebar)
- `public/images/poslg.png` — Legacy template icon

---

<div align="center">

<sub>Built for GB FEVE Store with Laravel 9, React 16, and Bootstrap 4 · <a href="LICENSE">MIT License</a></sub>

</div>
