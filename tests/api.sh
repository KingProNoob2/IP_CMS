#!/usr/bin/env bash
# End-to-end cURL test suite for the IP_CMS Laravel REST API.
# Usage:
#   1. Run migrations:
#        php artisan migrate
#   2. Start the Laravel development server:
#        php artisan serve --port=8000
#   3. Run this script in another terminal:
#        ./tests/api.sh
#
# If no user exists yet, the script automatically completes first-run setup
# using ADMIN_USER / ADMIN_PASS. If setup is already complete, pass existing
# credentials via environment variables:
#   BASE_URL=http://127.0.0.1:8000 ADMIN_USER=youruser ADMIN_PASS=yourpass ./tests/api.sh

set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ADMIN_USER="${ADMIN_USER:-cms_test_admin}"
ADMIN_PASS="${ADMIN_PASS:-testAdminPass123}"

PASS_COUNT=0
FAIL_COUNT=0

assert_status() {
    local description="$1"
    local expected="$2"
    local actual="$3"

    if [ "$actual" = "$expected" ]; then
        echo "[PASS] $description (HTTP $actual)"
        PASS_COUNT=$((PASS_COUNT + 1))
    else
        echo "[FAIL] $description (expected HTTP $expected, got HTTP $actual)"
        FAIL_COUNT=$((FAIL_COUNT + 1))
    fi
}

echo "=== IP_CMS Laravel API Integration Tests ($BASE_URL) ==="

# 1. Public GET /api/novinky
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL/api/novinky")
assert_status "GET /api/novinky (public)" "200" "$CODE"

# 2. Public GET /api/zvirata (scraped animals)
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL/api/zvirata")
assert_status "GET /api/zvirata (public scraped animals)" "200" "$CODE"

# 3. Unauthenticated POST /api/zvirata/scrape -> 401
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/zvirata/scrape" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"pages":1}')
assert_status "POST /api/zvirata/scrape without token returns 401" "401" "$CODE"

# 4. First-run setup (if needed) or login -> Bearer token
SETUP_STATUS=$(curl -s "$BASE_URL/api/setup/status")
NEEDS_SETUP=$(php -r '$d = json_decode($argv[1], true); echo !empty($d["needs_setup"]) ? "1" : "0";' "$SETUP_STATUS")

if [ "$NEEDS_SETUP" = "1" ]; then
    SETUP_RESP=$(curl -s -w "\n%{http_code}" \
        -X POST "$BASE_URL/api/setup" \
        -H "Content-Type: application/json" \
        -H "Accept: application/json" \
        -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\",\"password_confirmation\":\"$ADMIN_PASS\"}")
    SETUP_CODE=$(echo "$SETUP_RESP" | tail -n1)
    SETUP_BODY=$(echo "$SETUP_RESP" | sed '$d')
    assert_status "POST /api/setup (first-run wizard)" "201" "$SETUP_CODE"
    TOKEN=$(php -r '$d = json_decode($argv[1], true); echo $d["token"] ?? "";' "$SETUP_BODY")
else
    LOGIN_RESP=$(curl -s -w "\n%{http_code}" \
        -X POST "$BASE_URL/api/auth/login" \
        -H "Content-Type: application/json" \
        -H "Accept: application/json" \
        -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\"}")
    LOGIN_CODE=$(echo "$LOGIN_RESP" | tail -n1)
    LOGIN_BODY=$(echo "$LOGIN_RESP" | sed '$d')
    assert_status "POST /api/auth/login" "200" "$LOGIN_CODE"
    TOKEN=$(php -r '$d = json_decode($argv[1], true); echo $d["token"] ?? "";' "$LOGIN_BODY")
fi

if [ -z "$TOKEN" ]; then
    echo "[FAIL] Could not extract Bearer token from auth/setup response"
    exit 1
fi
AUTH_HEADER="Authorization: Bearer $TOKEN"

# 5. Create, Update, Delete Novinka with Czech diacritics
CREATE_RESP=$(curl -s -w "\n%{http_code}" \
    -X POST "$BASE_URL/api/novinky" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"Title":"Příliš žluťoučký kůň","Subtitle":"Testovací podnadpis","Content":"Obsah s českou diakritikou.","Přílohy":["/api/attachments/ukazka.pdf"]}')
CREATE_CODE=$(echo "$CREATE_RESP" | tail -n1)
CREATE_BODY=$(echo "$CREATE_RESP" | sed '$d')
assert_status "POST /api/novinky (authenticated)" "201" "$CREATE_CODE"

NOVINKA_UID=$(php -r '$d = json_decode($argv[1], true); echo $d["uid"] ?? "";' "$CREATE_BODY")

CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X PUT "$BASE_URL/api/novinky/$NOVINKA_UID" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"Title":"Aktualizovaný článek","Subtitle":"Nový podnadpis","Content":"Nový obsah.","Přílohy":null}')
assert_status "PUT /api/novinky/{uid}" "200" "$CODE"

CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X DELETE "$BASE_URL/api/novinky/$NOVINKA_UID" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json")
assert_status "DELETE /api/novinky/{uid}" "204" "$CODE"

# 6. Trigger live animal scraper (1 page)
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/zvirata/scrape" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"pages":1,"download_images":true}')
assert_status "POST /api/zvirata/scrape (live page 1)" "200" "$CODE"

# 7. Malformed JSON -> 400
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/novinky" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{broken json')
assert_status "Malformed JSON returns 400" "400" "$CODE"

# 8. Upload & download attachment
TMP_FILE=$(mktemp /tmp/ip_cms_test.XXXXXX)
echo "Test attachment content" > "$TMP_FILE"
UPLOAD_RESP=$(curl -s -w "\n%{http_code}" \
    -X POST "$BASE_URL/api/attachments" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json" \
    -F "file=@$TMP_FILE;type=text/plain")
rm -f "$TMP_FILE"
UPLOAD_CODE=$(echo "$UPLOAD_RESP" | tail -n1)
UPLOAD_BODY=$(echo "$UPLOAD_RESP" | sed '$d')
assert_status "POST /api/attachments (text/plain)" "201" "$UPLOAD_CODE"

ATTACH_URL=$(php -r '$d = json_decode($argv[1], true); echo $d["url"] ?? "";' "$UPLOAD_BODY")
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL$ATTACH_URL")
assert_status "GET $ATTACH_URL (public download)" "200" "$CODE"

# 9. Users CRUD
TEST_USER="test_api_user_$$"
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/users" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d "{\"username\":\"$TEST_USER\",\"password\":\"testPass123\"}")
assert_status "POST /api/users (create user)" "201" "$CODE"

CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X DELETE "$BASE_URL/api/users/$TEST_USER" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json")
assert_status "DELETE /api/users/{username}" "200" "$CODE"

# 10. Logout
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/auth/logout" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json")
assert_status "POST /api/auth/logout" "200" "$CODE"

echo ""
echo "=== Summary: $PASS_COUNT passed, $FAIL_COUNT failed ==="
[ "$FAIL_COUNT" -eq 0 ]
