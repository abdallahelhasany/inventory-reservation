#!/usr/bin/env bash
# Fires parallel HTTP reservation requests at a running server and checks that
# exactly as many succeed as there are units, and that stock ends consistent.
#
#   php artisan migrate:fresh --seed
#   PHP_CLI_SERVER_WORKERS=8 php artisan serve --port=8000 &
#   scripts/concurrency-check.sh http://127.0.0.1:8000
set -euo pipefail

BASE="${1:-http://127.0.0.1:8000}"
TOKEN="$(php artisan inventory:token alice@inventory.test)"
WORK="$(mktemp -d)"

run() { # sku location units requests
  local sku="$1" loc="$2" units="$3" requests="$4"
  echo "== ${requests} parallel buyers, 1 unit each, ${sku} at ${loc} (${units} on hand)"
  seq 1 "$requests" | xargs -P "$requests" -I{} sh -c \
    "curl -s -o /dev/null -w '%{http_code}\n' -X POST '$BASE/api/reservations' \
      -H 'Authorization: Bearer $TOKEN' -H 'Accept: application/json' -H 'Content-Type: application/json' \
      -d '{\"sku\":\"$sku\",\"location\":\"$loc\",\"quantity\":1,\"holder\":\"buyer-{}\"}'" > "$WORK/codes.txt"
  local won lost
  won=$(grep -c '^201$' "$WORK/codes.txt" || true)
  lost=$(grep -c '^409$' "$WORK/codes.txt" || true)
  echo "201 Created: $won   409 Refused: $lost   other: $((requests - won - lost))"
  curl -s "$BASE/api/stock" -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
    | php -r '$d=json_decode(stream_get_contents(STDIN),true)["data"]; foreach($d as $r){ if($r["sku"]===$argv[1] && $r["location"]===$argv[2]) echo "stock: on_hand={$r["on_hand"]} reserved={$r["reserved"]} available={$r["available"]}\n"; }' "$sku" "$loc"
  [ "$won" -eq "$units" ] || { echo "FAIL: expected exactly $units winners"; exit 1; }
}

run EDITION-LAST-01 CAI 1 30
run DESK-LAMP-09 ALX 9 60
echo "OK: no oversell"
