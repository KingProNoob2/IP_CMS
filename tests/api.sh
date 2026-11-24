#!/usr/bin/env bash
set -e

BASE_URL="${API_URL:-http://127.0.0.1:8000}"
echo "Running API tests against $BASE_URL..."

pass_count=0
fail_count=0

assert_eq() {
  local expected="$1"
  local actual="$2"
  local msg="$3"
  if [ "$expected" != "$actual" ]; then
    echo "[FAIL] $msg (Expected: '$expected', Got: '$actual')"
    fail_count=$((fail_count + 1))
    exit 1
  else
    echo "[PASS] $msg"
    pass_count=$((pass_count + 1))
  fi
}

HEADER_FILE="/tmp/headers.txt"

# --- Test Auth: Unauthorized check ---
echo -e "\n--- Test 0: Unauthorized Write Request (401) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" -X POST "$BASE_URL/api/novinky" \
  -H "Content-Type: application/json" \
  -d '{"Title": "Test"}')
assert_eq "401" "$STATUS" "POST /api/novinky without Bearer token must return 401"

# --- Setup Admin User for Tests ---
echo -e "\n--- Setup: Seed Admin User & Login ---"
php -r '
require_once "src/Autoloader.php";
$repo = new App\Repositories\CredentialsRepository();
$repo->setCredential("testadmin", "password123");
'

# Login to get Bearer token
STATUS=$(curl -s -o /tmp/login.json -w "%{http_code}" -X POST "$BASE_URL/api/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"username": "testadmin", "password": "password123"}')
assert_eq "200" "$STATUS" "POST /api/auth/login should return 200"

TOKEN=$(php -r '$data = json_decode(file_get_contents("/tmp/login.json"), true); echo $data["token"] ?? "";')
if [ -z "$TOKEN" ]; then
  echo "[FAIL] Failed to extract Bearer token from login response"
  exit 1
fi
echo "[PASS] Authenticated! Bearer token: ${TOKEN:0:16}..."
AUTH_HEADER="Authorization: Bearer $TOKEN"

# 1. Novinky: Validation error (missing fields) -> 422
echo -e "\n--- Test 1: Novinky Validation (422) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" -X POST "$BASE_URL/api/novinky" \
  -H "Content-Type: application/json" \
  -H "$AUTH_HEADER" \
  -d '{"Title": ""}')
assert_eq "422" "$STATUS" "POST /api/novinky with empty title should return 422"

# 2. Novinky: Create new record -> 201 + check Location header
echo -e "\n--- Test 2: Novinky Create (201) ---"
STATUS=$(curl -s -D "$HEADER_FILE" -o /tmp/resp.json -w "%{http_code}" -X POST "$BASE_URL/api/novinky" \
  -H "Content-Type: application/json" \
  -H "$AUTH_HEADER" \
  -d '{
    "Title": "Testovací zpráva",
    "Subtitle": "Podtitul testu",
    "Content": "Detailní obsah testovací zprávy s diakritikou: Příliš žluťoučký kůň.",
    "Přílohy": ["https://example.com/test.pdf"]
  }')
assert_eq "201" "$STATUS" "POST /api/novinky should return 201"
NOVINKA_UID=$(grep -i "Location:" "$HEADER_FILE" | awk '{print $2}' | tr -d '\r' | sed 's|/api/novinky/||')
echo "Created Novinka UID: $NOVINKA_UID"

# 3. Novinky: GET list -> 200 (Public)
echo -e "\n--- Test 3: Novinky List (200 - Public) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" "$BASE_URL/api/novinky")
assert_eq "200" "$STATUS" "GET /api/novinky should return 200"
grep -q "$NOVINKA_UID" /tmp/resp.json || { echo "[FAIL] Novinka UID not in list"; exit 1; }
echo "[PASS] Newly created Novinka present in list"

# 4. Novinky: GET single -> 200 (Public)
echo -e "\n--- Test 4: Novinky Get Single (200 - Public) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" "$BASE_URL/api/novinky/$NOVINKA_UID")
assert_eq "200" "$STATUS" "GET /api/novinky/$NOVINKA_UID should return 200"

# 5. Novinky: PUT update -> 200 (Protected)
echo -e "\n--- Test 5: Novinky Update (200 - Protected) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" -X PUT "$BASE_URL/api/novinky/$NOVINKA_UID" \
  -H "Content-Type: application/json" \
  -H "$AUTH_HEADER" \
  -d '{
    "Title": "Aktualizovaný titulek",
    "Subtitle": "Nový podtitul",
    "Content": "Aktualizovaný obsah",
    "Přílohy": []
  }')
assert_eq "200" "$STATUS" "PUT /api/novinky/$NOVINKA_UID should return 200"
grep -q "Aktualizovaný titulek" /tmp/resp.json || { echo "[FAIL] Novinka title not updated"; exit 1; }
echo "[PASS] Novinka updated successfully"

# 6. Novinky: DELETE -> 204 (Protected)
echo -e "\n--- Test 6: Novinky Delete (204 - Protected) ---"
STATUS=$(curl -s -o /dev/null -w "%{http_code}" -X DELETE "$BASE_URL/api/novinky/$NOVINKA_UID" \
  -H "$AUTH_HEADER")
assert_eq "204" "$STATUS" "DELETE /api/novinky/$NOVINKA_UID should return 204"

# 7. Novinky: GET deleted -> 404
echo -e "\n--- Test 7: Novinky Get Deleted (404) ---"
STATUS=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL/api/novinky/$NOVINKA_UID")
assert_eq "404" "$STATUS" "GET /api/novinky/$NOVINKA_UID after delete should return 404"

# 8. Zvířata: Validation error (invalid stav) -> 422
echo -e "\n--- Test 8: Zvířata Validation (422) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" -X POST "$BASE_URL/api/zvirata" \
  -H "Content-Type: application/json" \
  -H "$AUTH_HEADER" \
  -d '{"Name": "Rex", "Content": "Pes", "Price": 100, "Image": "http://img.cz", "Stav": "invalid_status"}')
assert_eq "422" "$STATUS" "POST /api/zvirata with invalid stav should return 422"

# 9. Zvířata: Create record -> 201 (Protected)
echo -e "\n--- Test 9: Zvířata Create (201 - Protected) ---"
STATUS=$(curl -s -D "$HEADER_FILE" -o /tmp/resp.json -w "%{http_code}" -X POST "$BASE_URL/api/zvirata" \
  -H "Content-Type: application/json" \
  -H "$AUTH_HEADER" \
  -d '{
    "Name": "Alík (Jezevčík)",
    "Content": "Malý společenský pejsek.",
    "Price": 2500.50,
    "Image": "https://images.unsplash.com/photo-1543466835-00a7907e9de1",
    "Stav": "available"
  }')
assert_eq "201" "$STATUS" "POST /api/zvirata should return 201"
ZVIRE_UID=$(grep -i "Location:" "$HEADER_FILE" | awk '{print $2}' | tr -d '\r' | sed 's|/api/zvirata/||')
echo "Created Zvire UID: $ZVIRE_UID"

# 10. Zvířata: Filtering & Sorting -> 200 (Public)
echo -e "\n--- Test 10: Zvířata Filter & Sort (200 - Public) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" "$BASE_URL/api/zvirata?stav=available&sort=price&order=asc")
assert_eq "200" "$STATUS" "GET /api/zvirata?stav=available&sort=price&order=asc should return 200"
grep -q "$ZVIRE_UID" /tmp/resp.json || { echo "[FAIL] Filtered Zvire UID not in list"; exit 1; }
echo "[PASS] Filter and sort works"

# 11. Zvířata: PUT update -> 200 (Protected)
echo -e "\n--- Test 11: Zvířata Update (200 - Protected) ---"
STATUS=$(curl -s -o /tmp/resp.json -w "%{http_code}" -X PUT "$BASE_URL/api/zvirata/$ZVIRE_UID" \
  -H "Content-Type: application/json" \
  -H "$AUTH_HEADER" \
  -d '{
    "Name": "Alík (Rezervovaný)",
    "Content": "Čeká na odvoz do nového domova.",
    "Price": 2500.50,
    "Image": "https://images.unsplash.com/photo-1543466835-00a7907e9de1",
    "Stav": "reserved"
  }')
assert_eq "200" "$STATUS" "PUT /api/zvirata/$ZVIRE_UID should return 200"
grep -q "reserved" /tmp/resp.json || { echo "[FAIL] Zvire stav not updated to reserved"; exit 1; }
echo "[PASS] Zvire updated successfully"

# 12. Zvířata: DELETE -> 204 (Protected)
echo -e "\n--- Test 12: Zvířata Delete (204 - Protected) ---"
STATUS=$(curl -s -o /dev/null -w "%{http_code}" -X DELETE "$BASE_URL/api/zvirata/$ZVIRE_UID" \
  -H "$AUTH_HEADER")
assert_eq "204" "$STATUS" "DELETE /api/zvirata/$ZVIRE_UID should return 204"

# 13. Zvířata: GET deleted -> 404
echo -e "\n--- Test 13: Zvířata Get Deleted (404) ---"
STATUS=$(curl -s -o /dev/null -w "%{http_code}" "$BASE_URL/api/zvirata/$ZVIRE_UID")
assert_eq "404" "$STATUS" "GET /api/zvirata/$ZVIRE_UID after delete should return 404"

echo -e "\n======================================"
echo "ALL TESTS PASSED! ($pass_count passed, $fail_count failed)"
echo "======================================"
