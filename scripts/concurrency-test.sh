#!/usr/bin/env bash
#
# Race-condition demo for API 1.
# Logs in, then fires N simultaneous requests for the SAME court/date/time and prints
# how many got each HTTP status.
#
# Expected result:   1 x 201 (the winner)   and   N-1 x 409 (everyone else)
# A broken implementation (no lock) would print several 201s = double booking.
#
# Requirements
#   * MySQL (or PostgreSQL) as DB_CONNECTION - SQLite ignores row locks (see README, "Concurrency").
#   * A server that really handles requests in parallel (Apache/Nginx+PHP-FPM, WAMP, Valet, or
#     `PHP_CLI_SERVER_WORKERS=8 php artisan serve` on Linux/macOS). Plain `php artisan serve`
#     handles ONE request at a time, which hides the race.
#   * Seeded data:  php artisan migrate:fresh --seed   (demo user: phone 9999999999 / password "password")
#   * The API allows 60 requests/min per client; keep N below that or wait a minute between runs.
#
# Usage:  ./scripts/concurrency-test.sh            (defaults)
#         N=30 COURT_ID=2 START=14:00 END=15:00 ./scripts/concurrency-test.sh

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
N="${N:-20}"
PHONE="${PHONE:-9999999999}"
PASSWORD="${PASSWORD:-password}"
COURT_ID="${COURT_ID:-1}"
START="${START:-10:00}"
END="${END:-11:00}"
BOOKING_DATE="${BOOKING_DATE:-$(date -d '+2 days' +%F 2>/dev/null || date -v+2d +%F)}"

echo "Logging in as ${PHONE} ..."
TOKEN="$(curl -s -X POST "${BASE_URL}/api/login" \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -d "{\"phone\":\"${PHONE}\",\"password\":\"${PASSWORD}\"}" \
  | sed -n 's/.*"token":"\([^"]*\)".*/\1/p')"

if [ -z "${TOKEN}" ]; then
  echo "Login failed. Check BASE_URL, the seeded user and PHONE / PASSWORD." >&2
  exit 1
fi

echo "Sending ${N} parallel requests: court ${COURT_ID}, ${BOOKING_DATE} ${START}-${END}"

# The booking owner comes from the token, so the body has no user_id.
seq 1 "${N}" | xargs -P "${N}" -I{} curl -s -o /dev/null -w "%{http_code}\n" \
  -X POST "${BASE_URL}/api/bookings" \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json' \
  -H "Authorization: Bearer ${TOKEN}" \
  -d "{\"court_id\":${COURT_ID},\"booking_date\":\"${BOOKING_DATE}\",\"start_time\":\"${START}\",\"end_time\":\"${END}\"}" \
  | sort | uniq -c

echo
echo "Expect exactly one 201 and the rest 409."