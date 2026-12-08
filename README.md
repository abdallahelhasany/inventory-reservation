# Inventory Reservation

Temporary stock holds at checkout that stop overselling. Laravel 13, PHP 8.3, sqlite for the demo, MySQL-compatible migrations.

By Abdallah Elhasany | عبدالله الحسني

## How it works

- Stock lives per SKU per location (`stock_levels`: `on_hand`, `reserved`). **Available = on hand - reserved**, and it can never go below zero.
- **Reserve** (`App\Inventory\ReserveStock`) takes units for a hold window. The check and the increment are a single conditional `UPDATE ... WHERE on_hand - reserved >= n`, so two buyers racing for the last unit cannot both win. The loser gets `Only N left` (HTTP 409 on the API).
- **Expire** (`ExpireReservations`, scheduled every minute as `inventory:expire`) releases lapsed holds. Each hold is flipped with a conditional update, so running the sweep twice, or at the same time as a commit, never releases units twice. A lapsed hold also never blocks a new buyer, and cannot be committed, even before the sweep reaches it.
- **Release** (`ReleaseReservation`) gives units back early (cart abandoned).
- **Commit** (`CommitReservation`) turns the hold into a real decrement of `on_hand` (order placed). Refused after the window.
- **Adjust** (`AdjustStock`) receives or writes off stock; it refuses to drop `on_hand` below what is currently held.
- Every step writes an `inventory_events` row with the counters after it.

## Pages

| Page | Who |
|---|---|
| Stock list: on hand, reserved, available, split bar, adjust | everyone signed in (adjust: admin) |
| Checkout demo with a live countdown that flips to expired | everyone signed in (own holds; admin sees all) |
| Reservation timeline per SKU: who holds what until when | admin |
| Event log with type, SKU and location filters | admin |

## API

Bearer token per user: `php artisan inventory:token alice@inventory.test` (shown once, only a SHA-256 hash is stored).

| | |
|---|---|
| `GET /api/stock` | stock per SKU and location |
| `POST /api/reservations` `{sku, location, quantity, ttl_seconds?, holder?}` | 201, or 409 `{message, available, requested}` |
| `GET /api/reservations/{uuid}` | one hold |
| `POST /api/reservations/{uuid}/commit` | place the order |
| `DELETE /api/reservations/{uuid}` | release early |

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
PHP_CLI_SERVER_WORKERS=8 php artisan serve
php artisan schedule:work          # in a second terminal, runs the expiry sweep
```

Demo accounts (password `password`): `admin@inventory.test`, `alice@`, `bob@`, `carol@`. The seed includes `EDITION-LAST-01`, a SKU with exactly one unit, to try the last-unit race by hand.

## Tests

```bash
php artisan test                       # 43 tests, feature and unit
scripts/concurrency-check.sh           # parallel HTTP race, see docs/CONCURRENCY.md
```

Production notes: use MySQL/InnoDB with `READ COMMITTED` or `REPEATABLE READ`; the conditional UPDATE is atomic on both. For sqlite the config enables WAL, a busy timeout and immediate write transactions so parallel requests queue instead of failing.
