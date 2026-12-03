# X-PECS

X-PECS is a PHP smartphone catalog and storefront with customer accounts, a cart, orders, and an admin area.

## About this project

X-PECS was created by second- and third-year students of Our Lady of Fatima University (OLFU), College of Computer Studies, as a Web Development 2 course project. It is an educational exercise in planning and building a web application, including a product catalog, shopping flow, order management, and administrative tools.

The project is intended for demonstration and educational use only. Product listings, prices, customer accounts, orders, reviews, and other sample content are fictional and do not represent real people, businesses, transactions, or offers. Payment screens are simulations; no real payments are processed. Please treat the site and its content as a demo, not as a live store.

## CCScloud

**Live website:** [https://xpecs.ccscloud.xyz/](https://xpecs.ccscloud.xyz/)

This project is hosted on [CCScloud](https://ccscloud.xyz/), a platform created by OLFU College of Computer Studies students as a fourth-year capstone project. CCScloud is intended for use by OLFU CCS students only.

## Project layout

- `src/` — application, database, and repository classes, with the admin page in `src/admin/`
- `public/` — browser assets (JavaScript and stylesheets)
- `admin/` — public entry point that loads the admin page from `src/admin/`
- `scripts/` — local maintenance and demo-data scripts
- `data/` — local SQLite database, created automatically when needed
- `index.php` — storefront entry point

The folder names follow common PHP project conventions. The application uses constructor injection to wire its database repositories into the `Application` class.

## Requirements

- PHP 8.0 or newer
- PDO with the MySQL driver, or PDO with the SQLite driver for the local fallback

No Composer or npm dependencies are required.

## Run locally

### Windows

From the project directory, run:

```powershell
powershell -ExecutionPolicy Bypass -File .\run-local.ps1
```

The launcher uses PHP if it is already on `PATH`. Otherwise, it downloads a pinned PHP 8.4 CLI build into the ignored `tools/php/` folder and checks its SHA-256 checksum before extracting it. It enables PDO SQLite and starts the server on <http://127.0.0.1:8000>. The download is only needed the first time.

### macOS or Linux

Install PHP 8.0 or newer with PDO SQLite enabled, then run:

```sh
php -S 127.0.0.1:8000
```

Open <http://127.0.0.1:8000> after the server starts. Stop it with `Ctrl+C`.

By default, the app uses a local MySQL database named `xpecs` and falls back to SQLite at `data/xpecs.sqlite` if MySQL is unavailable. It reads database and admin settings from process environment variables; it does not load `.env` files. See [`.env.example`](.env.example) for the available settings. Local database files, PHP runtime files, and credentials are excluded from Git.

To create the initial super-admin account, set `ADMIN_PASSWORD` to a unique password of at least 12 characters before the first run. `ADMIN_USERNAME` and `ADMIN_EMAIL` can also be customized. If the chosen username already belongs to a non-admin account, startup stops instead of promoting that account.

## Demo data

The optional demo-data script replaces local demo records. Run it only against a disposable local database:

On Windows, after running `run-local.ps1` once:

```powershell
.\tools\php\php.exe .\scripts\seed_demo.php --confirm-local-demo-reset
```

On macOS or Linux:

```sh
php scripts/seed_demo.php --confirm-local-demo-reset
```

## Publishing

Commit the source files and `.env.example`, but do not commit `.env` files, database files, or credentials. Configure secrets in your hosting provider's environment settings.
