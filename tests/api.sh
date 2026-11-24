#!/usr/bin/env bash
# End-to-end cURL test suite for the IP_CMS Laravel REST API.
# Usage:
#   1. Run migrations and seed the default admin user:
#        php artisan migrate --seed
#   2. Start the Laravel development server:
#        php artisan serve --port=8000
#   3. Run this script in another terminal:
#        ./tests/api.sh
#
# Optional overrides:
#   BASE_URL=http://127.0.0.1:8000 ADMIN_USER=admin ADMIN_PASS=password123 ./tests/api.sh

set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
ADMIN_USER="${ADMIN_USER:-admin}"
ADMIN_PASS="${ADMIN_PASS:-password123}"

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

# 2. Public GET /api/zvirata
CODE=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL/api/zvirata?stav=available&sort=price&order=asc")
assert_status "GET /api/zvirata with filter & sort (public)" "200" "$CODE"

# 3. Unauthenticated POST /api/novinky -> 401
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/novinky" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"Title":"Blocked","Subtitle":"Sub","Content":"Body"}')
assert_status "POST /api/novinky without token returns 401" "401" "$CODE"

# 4. Login -> Bearer token
LOGIN_RESP=$(curl -s -w "\n%{http_code}" \
    -X POST "$BASE_URL/api/auth/login" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d "{\"username\":\"$ADMIN_USER\",\"password\":\"$ADMIN_PASS\"}")
LOGIN_CODE=$(echo "$LOGIN_RESP" | tail -n1)
LOGIN_BODY=$(echo "$LOGIN_RESP" | sed '$d')
assert_status "POST /api/auth/login" "200" "$LOGIN_CODE"

TOKEN=$(php -r '$d = json_decode($argv[1], true); echo $d["token"] ?? "";' "$LOGIN_BODY")
if [ -z "$TOKEN" ]; then
    echo "[FAIL] Could not extract Bearer token from login response: $LOGIN_BODY"
    exit 1
fi
AUTH_HEADER="Authorization: Bearer $TOKEN"

# 5. Create Novinka with Czech diacritics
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

# 6. Update Novinka (clear Přílohy)
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X PUT "$BASE_URL/api/novinky/$NOVINKA_UID" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"Title":"Aktualizovaný článek","Subtitle":"Nový podnadpis","Content":"Nový obsah.","Přílohy":null}')
assert_status "PUT /api/novinky/{uid}" "200" "$CODE"

# 7. Delete Novinka
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X DELETE "$BASE_URL/api/novinky/$NOVINKA_UID" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json")
assert_status "DELETE /api/novinky/{uid}" "204" "$CODE"

# 8. Create, Read, Update, Delete Zvire
ZVIRE_RESP=$(curl -s -w "\n%{http_code}" \
    -X POST "$BASE_URL/api/zvirata" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"Name":"Gekončík noční","Content":"Zdravý odchov","Price":1450.50,"Image":"/api/attachments/gekon.jpg","Stav":"available"}')
ZVIRE_CODE=$(echo "$ZVIRE_RESP" | tail -n1)
ZVIRE_BODY=$(echo "$ZVIRE_RESP" | sed '$d')
assert_status "POST /api/zvirata (authenticated)" "201" "$ZVIRE_CODE"

ZVIRE_UID=$(php -r '$d = json_decode($argv[1], true); echo $d["uid"] ?? "";' "$ZVIRE_BODY")

CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X PUT "$BASE_URL/api/zvirata/$ZVIRE_UID" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{"Name":"Gekončík noční","Content":"Rezervováno","Price":1450.50,"Stav":"reserved"}')
assert_status "PUT /api/zvirata/{uid}" "200" "$CODE"

CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X DELETE "$BASE_URL/api/zvirata/$ZVIRE_UID" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json")
assert_status "DELETE /api/zvirata/{uid}" "204" "$CODE"

# 9. Malformed JSON -> 400
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/novinky" \
    -H "$AUTH_HEADER" \
    -H "Content-Type: application/json" \
    -H "Accept: application/json" \
    -d '{broken json')
assert_status "Malformed JSON returns 400" "400" "$CODE"

# 10. Upload & download attachment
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

# 11. Users CRUD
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

# 12. Logout
CODE=$(curl -s -o /dev/null -w "%{http_code}" \
    -X POST "$BASE_URL/api/auth/logout" \
    -H "$AUTH_HEADER" \
    -H "Accept: application/json")
assert_status "POST /api/auth/logout" "200" "$CODE"

echo ""
echo "=== Summary: $PASS_COUNT passed, $FAIL_COUNT failed ==="
[ "$FAIL_COUNT" -eq 0 ]
