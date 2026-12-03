# Concurrency check

Real HTTP requests against a running server (`PHP_CLI_SERVER_WORKERS=8 php artisan serve`, sqlite in WAL mode with immediate write transactions). 30 buyers race for the last notebook, then 60 buyers race for 9 lamps. Reproduce with `scripts/concurrency-check.sh`.

```
== 30 parallel buyers, 1 unit each, EDITION-LAST-01 at CAI (1 on hand)
201 Created: 1   409 Refused: 29   other: 0
stock: on_hand=1 reserved=1 available=0
== 60 parallel buyers, 1 unit each, DESK-LAMP-09 at ALX (9 on hand)
201 Created: 9   409 Refused: 51   other: 0
stock: on_hand=9 reserved=9 available=0
OK: no oversell
levels out of balance after concurrency run: 0
```

Why it holds: `ReserveStock` does the check and the increment as one statement, `UPDATE stock_levels SET reserved = reserved + n WHERE id = ? AND on_hand - reserved >= n`. The database serialises those writes, so a second buyer for the last unit matches zero rows and gets a 409 "Only N left". After the run every stock row was checked: `reserved` equals the sum of its active holds and `on_hand >= reserved`.
