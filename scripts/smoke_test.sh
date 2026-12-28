#!/usr/bin/env bash
# Smoke test for a running NStudio instance: ./scripts/smoke_test.sh [base_url]
set -u

BASE="${1:-http://localhost:8080}"
BASE="${BASE%/}"
WORK="$(mktemp -d)"
JAR="$WORK/cookies.txt"
JAR2="$WORK/cookies2.txt"
PAGES="$WORK/pages"
mkdir -p "$PAGES"
FAILS=0
STAMP="$(date +%s)"
USER1="smoke$STAMP"
USER2="smokeb$STAMP"
PASS="Sm0ke-pass!"

pass() { echo "PASS  $*"; }
fail() { echo "FAIL  $*"; FAILS=$((FAILS + 1)); }

# Stock checks read the local Docker DB, so they only run against localhost
dbq() { docker compose exec -T db sh -c 'mysql --default-character-set=utf8mb4 -uroot -p"$MYSQL_ROOT_PASSWORD" -N ecommerce_db 2>/dev/null' <<< "$1"; }
DB_CHECKS=0
case "$BASE" in http://localhost*|http://127.0.0.1*) dbq "SELECT 1" > /dev/null 2>&1 && DB_CHECKS=1 ;; esac

# fetch NAME URL [curl args...] -> saves body to $PAGES/NAME, prints status code
fetch() {
    local name="$1" url="$2"
    shift 2
    echo "$name $url" >> "$WORK/urls.txt"
    curl -s -o "$PAGES/$name" -w '%{http_code}' -b "$JAR" -c "$JAR" -H "X-CSRF-Token: $(cat "$WORK/token" 2>/dev/null)" "$@" "$url"
    save_token "$PAGES/$name" "$WORK/token"
}

# Remember the CSRF token from the last page that had one
save_token() {
    local t
    t=$(grep -oE 'name="csrf-token" content="[a-f0-9]+"' "$1" 2>/dev/null | head -1 | sed 's/.*content="//; s/"$//')
    [ -n "$t" ] && echo "$t" > "$2"
    return 0
}

expect_code() {
    local want="$1" got="$2" label="$3"
    if [ "$got" = "$want" ]; then pass "$label ($got)"; else fail "$label (got $got, want $want)"; fi
}

expect_body() {
    local name="$1" pattern="$2" label="$3"
    if grep -qE -- "$pattern" "$PAGES/$name"; then pass "$label"; else fail "$label (pattern not found: $pattern)"; fi
}

reject_body() {
    local name="$1" pattern="$2" label="$3"
    if grep -qE -- "$pattern" "$PAGES/$name"; then fail "$label (found: $pattern)"; else pass "$label"; fi
}

echo "== Public pages"
for p in "home|/" "men|/men.php" "women|/women.php" "community|/community.php" "login|/login.php" "signup|/signup.php"; do
    name="${p%%|*}"; path="${p#*|}"
    expect_code 200 "$(fetch "$name" "$BASE$path")" "GET $path"
done
expect_code 200 "$(fetch healthz "$BASE/healthz.php")" "GET /healthz.php"
expect_body healthz '^ok$' "healthz says ok"
expect_body men 'COLOUR-BLOCK|Colour-Block Tailored Shirt' "men page lists Colour-Block Tailored Shirt"
expect_body women 'Velvet Midi Dress' "women page lists the velvet dress"

echo "== Search"
expect_code 200 "$(fetch search_shirt "$BASE/views/search.php?key=shirt")" "GET search?key=shirt"
expect_body search_shirt 'Oversized Cotton-Twill Shirt' "search finds shirts"
expect_code 200 "$(fetch search_quote "$BASE/views/search.php" -G --data-urlencode "key=it's \"quoted\" <b>")" "GET search with quotes"
reject_body search_quote '<b>' "search term is escaped in the page"
expect_code 200 "$(fetch ajax_search "$BASE/includes/ajax/search.php" -G --data-urlencode "keywords=sh'irt(")" "ajax search with quote and paren"
expect_body ajax_search '^\[' "ajax search returns a JSON array"
expect_code 200 "$(fetch ajax_search2 "$BASE/includes/ajax/search.php?keywords=jack")" "ajax search suggestions"
expect_body ajax_search2 'jacket' "ajax search suggests jacket"
expect_code 200 "$(fetch type_link "$BASE/views/search.php?type=2&category=MEN")" "category link search"
expect_body type_link 'Harrington' "category link lists jackets"

echo "== Product pages"
grep -ohE 'views/product\.php\?id=[0-9]+&(amp;)?colour=[0-9]+' "$PAGES/men" "$PAGES/women" | sed 's/&amp;/\&/' | sort -u > "$WORK/products.txt"
count=$(wc -l < "$WORK/products.txt" | tr -d ' ')
[ "$count" -ge 10 ] && pass "found $count product links" || fail "only $count product links"
i=0
while read -r link; do
    i=$((i + 1))
    expect_code 200 "$(fetch "product_$i" "$BASE/$link")" "GET /$link"
    expect_body "product_$i" 'data-size-id' "  product $i has size buttons"
done < "$WORK/products.txt"

echo "== SQL injection attempts"
code=$(fetch sqli_login "$BASE/login.php" --data-urlencode "usernameEmail=' OR '1'='1" --data-urlencode "password=' OR '1'='1" -d submit=1)
expect_code 200 "$code" "login with ' OR '1'='1 is not redirected"
expect_body sqli_login 'Incorrect Credentials' "login injection rejected"
code=$(fetch sqli_login2 "$BASE/login.php" --data-urlencode "usernameEmail=demo' -- " --data-urlencode "password=x" -d submit=1)
expect_body sqli_login2 'Incorrect Credentials' "login comment injection rejected"
fetch sqli_userauth "$BASE/includes/ajax/user_auth.php" -G --data-urlencode "username=' OR '1'='1" > /dev/null
expect_body sqli_userauth '^false$' "username check injection returns false"
rm -f "$JAR" "$WORK/token"
fetch fresh_session "$BASE/login.php" > /dev/null

echo "== Signup and login"
code=$(fetch signup_post "$BASE/signup.php" -d fname=Smoke -d lname=Tester -d contact=09170000000 \
    -d "username=$USER1" -d "email=$USER1@example.com" -d "password=$PASS" -d "confirmPass=$PASS" -d submit=1)
expect_code 302 "$code" "signup redirects"
code=$(fetch signup_dup "$BASE/signup.php" -d fname=Smoke -d lname=Tester -d contact=09170000000 \
    -d "username=$USER1" -d "email=$USER1@example.com" -d "password=$PASS" -d "confirmPass=$PASS" -d submit=1)
expect_body signup_dup 'Account Already Exist' "duplicate signup rejected"
code=$(fetch login_bad "$BASE/login.php" -d "usernameEmail=$USER1" -d "password=wrong" -d submit=1)
expect_body login_bad 'Incorrect Credentials' "wrong password rejected"
code=$(fetch login_post "$BASE/login.php" -d "usernameEmail=$USER1" -d "password=$PASS" -d submit=1)
expect_code 302 "$code" "login redirects"
expect_code 200 "$(fetch home_in "$BASE/")" "home while logged in"
expect_body home_in 'views/dashboard/profile.php' "nav shows account menu"

echo "== Cart"
first_link=$(head -1 "$WORK/products.txt")
fetch product_buy "$BASE/$first_link" > /dev/null
colour=$(grep -oE 'id="colourContainer" data-colour-id="[0-9]+"' "$PAGES/product_buy" | head -1 | grep -oE '[0-9]+')
size=$(grep -E 'data-size-id="[0-9]+"' "$PAGES/product_buy" | grep -v 'disabled' | head -1 | grep -oE 'data-size-id="[0-9]+"' | grep -oE '[0-9]+')
fetch add_cart "$BASE/includes/ajax/add_to_cart.php" -d action=add_to_cart -d "colour=$colour" -d "size=$size" > /dev/null
expect_body add_cart '^1$' "add to cart returns cart count 1"
expect_code 200 "$(fetch cart "$BASE/views/cart.php")" "GET cart"
item=$(grep -oE 'data-delete-item-id="[0-9]+"' "$PAGES/cart" | head -1 | grep -oE '[0-9]+')
[ -n "$item" ] && pass "cart shows item $item" || fail "cart has no item"
fetch qty "$BASE/includes/ajax/cart_quantity.php" -d action=add_quantity -d "item_id=$item" > /dev/null
expect_body qty '^\[2,' "quantity increased to 2"
fetch qty2 "$BASE/includes/ajax/cart_quantity.php" -d action=minus_quantity -d "item_id=$item" > /dev/null
expect_body qty2 '^\[1,' "quantity decreased to 1"
fetch qty3 "$BASE/includes/ajax/cart_quantity.php" -d action=add_quantity -d "item_id=$item" > /dev/null
expect_body qty3 '^\[2,' "quantity back to 2"
product_id=$(echo "$first_link" | grep -oE 'id=[0-9]+' | grep -oE '[0-9]+')
colour_value=$(grep -oE 'data-colour-value="[^"]+"' "$PAGES/cart" | head -1 | sed 's/data-colour-value="//; s/"$//')
expect_code 200 "$(fetch edit_cart "$BASE/includes/ajax/edit_cart.php" -G -d action=edit -d "product_id=$product_id" -d "item_id=$item" --data-urlencode "colour_value=$colour_value")" "edit cart variations"
expect_body edit_cart '<select' "edit cart returns a size picker"

echo "== CSRF"
code=$(curl -s -o "$PAGES/nocsrf_ajax" -w '%{http_code}' -b "$JAR" -H "X-Requested-With: XMLHttpRequest" "$BASE/includes/ajax/add_to_cart.php" -d action=add_to_cart -d "colour=$colour" -d "size=$size")
expect_code 403 "$code" "ajax POST without token is refused"
code=$(curl -s -o "$PAGES/badcsrf_form" -w '%{http_code}' -b "$JAR" "$BASE/includes/payment.php" -d csrf_token=wrong -d "pay=Pay Now")
expect_code 403 "$code" "form POST with a wrong token is refused"

echo "== Checkout"
[ "$DB_CHECKS" = 1 ] && stock_before=$(dbq "SELECT quantity FROM product_item WHERE id=$item")
expect_code 200 "$(fetch checkout "$BASE/views/checkout.php")" "GET checkout"
code=$(fetch pay "$BASE/includes/payment.php" -d fname=Smoke -d lname=Tester -d "email=$USER1@example.com" \
    --data-urlencode "street_name=12 O'Neil St, Brgy. Uno" -d pcode=1000 -d city=Manila -d "province=Metro Manila" \
    -d country=Philippines -d contact_number=09170000000 -d "payment_method=CASH ON DELIVERY" -d save=on -d "pay=Pay Now")
expect_code 302 "$code" "pay redirects to purchases"
expect_code 200 "$(fetch purchases "$BASE/views/dashboard/purchases.php")" "GET purchases"
expect_body purchases 'TO PAY' "purchases shows a TO PAY order"
order=$(grep -oE 'data-order-id="[0-9]+" id="cancelOrderBtn"' "$PAGES/purchases" | head -1 | grep -oE '[0-9]+')
[ -n "$order" ] && pass "order $order created" || fail "no order id on purchases page"
expect_code 200 "$(fetch cart_after "$BASE/views/cart.php")" "cart after checkout"
expect_body cart_after 'No item in cart' "cart emptied after checkout"
expect_code 200 "$(fetch view_more "$BASE/includes/ajax/view_more.php?orderID=$order")" "view order details"
expect_body view_more 'Order Quantity' "order details list items"
expect_code 200 "$(fetch address "$BASE/views/dashboard/address.php")" "GET address book"
expect_body address "O&#039;Neil" "saved address shown (escaped)"
expect_code 200 "$(fetch profile "$BASE/views/dashboard/profile.php")" "GET profile"

echo "== Order ownership"
curl -s -o "$WORK/p2" -c "$JAR2" -b "$JAR2" "$BASE/signup.php"; save_token "$WORK/p2" "$WORK/token2"; T2=$(cat "$WORK/token2")
code=$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR2" -b "$JAR2" -H "X-CSRF-Token: $T2" "$BASE/signup.php" -d fname=Other -d lname=User -d contact=09170000001 \
    -d "username=$USER2" -d "email=$USER2@example.com" -d "password=$PASS" -d "confirmPass=$PASS" -d submit=1)
curl -s -o /dev/null -c "$JAR2" -b "$JAR2" -H "X-CSRF-Token: $T2" "$BASE/login.php" -d "usernameEmail=$USER2" -d "password=$PASS" -d submit=1
other=$(curl -s -b "$JAR2" -H "X-CSRF-Token: $T2" "$BASE/includes/ajax/cancel_order.php" -d "orderID=$order")
[ "$other" = "ERROR" ] && pass "another user cannot cancel the order" || fail "another user cancel returned: $other"
other=$(curl -s -b "$JAR2" "$BASE/includes/ajax/view_more.php?orderID=$order")
[ -z "$(echo "$other" | tr -d '[:space:]')" ] && pass "another user cannot view the order" || fail "another user can view the order"

code=$(curl -s -o "$PAGES/other_address" -w '%{http_code}' -b "$JAR2" "$BASE/views/dashboard/address.php")
expect_code 200 "$code" "address page with no saved address"
expect_body other_address 'No added address yet' "empty address book message"
code=$(curl -s -o "$PAGES/other_checkout" -w '%{http_code}' -b "$JAR2" "$BASE/views/checkout.php")
expect_code 200 "$code" "checkout with an empty cart"

echo "== Cancel order"
fetch cancel "$BASE/includes/ajax/cancel_order.php" -d "orderID=$order" > /dev/null
expect_body cancel '^SUCCESS$' "cancel order"
expect_code 200 "$(fetch cancelled "$BASE/includes/ajax/cancelled_products.php")" "cancelled tab"
expect_body cancelled 'CANCELLED' "order shows as cancelled"
expect_code 200 "$(fetch purchases2 "$BASE/views/dashboard/purchases.php")" "purchases after cancel"
expect_body purchases2 'No - To pay items' "to-pay tab is empty"
fetch cancel_again "$BASE/includes/ajax/cancel_order.php" -d "orderID=$order" > /dev/null
expect_body cancel_again '^ERROR$' "cancelling twice is refused"

if [ "$DB_CHECKS" = 1 ]; then
    echo "== Stock"
    stock_after=$(dbq "SELECT quantity FROM product_item WHERE id=$item")
    [ "$stock_after" = "$stock_before" ] && pass "stock restored after cancel ($stock_after)" || fail "stock $stock_before before order, $stock_after after cancel"
    fetch add_cart2 "$BASE/includes/ajax/add_to_cart.php" -d action=add_to_cart -d "colour=$colour" -d "size=$size" > /dev/null
    fetch checkout2 "$BASE/views/checkout.php" > /dev/null
    orders_before=$(dbq "SELECT COUNT(*) FROM shop_order_tbl")
    dbq "UPDATE product_item SET quantity=0 WHERE id=$item"
    fetch pay_oos "$BASE/includes/payment.php" -d fname=Smoke -d lname=Tester -d "email=$USER1@example.com" \
        -d "street_name=1 Test St" -d pcode=1000 -d city=Manila -d "province=Metro Manila" \
        -d country=Philippines -d contact_number=09170000000 -d "payment_method=CASH ON DELIVERY" -d "pay=Pay Now" > /dev/null
    dbq "UPDATE product_item SET quantity=$stock_before WHERE id=$item"
    expect_body pay_oos 'out of stock' "checkout refused when stock runs out"
    orders_after=$(dbq "SELECT COUNT(*) FROM shop_order_tbl")
    [ "$orders_after" = "$orders_before" ] && pass "no order created when out of stock" || fail "order created despite no stock"
    fetch cart_oos "$BASE/views/cart.php" > /dev/null
    grep -q "data-delete-item-id=\"$item\"" "$PAGES/cart_oos" && pass "cart kept after failed checkout" || fail "cart emptied by failed checkout"
fi

echo "== Asset check"
if grep -rq '/nstudio/' "$PAGES"; then fail "a page still references /nstudio/"; else pass "no /nstudio/ references in fetched pages"; fi
# Resolve every local src/href/action against the page it appeared on.
python3 - "$WORK/urls.txt" "$PAGES" "$BASE" > "$WORK/assets.txt" <<'PY'
import re, sys, html
from urllib.parse import urljoin, urlsplit, quote
urls_file, pages, base = sys.argv[1:4]
seen = set()
for line in open(urls_file):
    name, url = line.split(" ", 1)
    url = url.strip()
    try:
        body = open(f"{pages}/{name}", encoding="utf-8", errors="replace").read()
    except FileNotFoundError:
        continue
    for ref in re.findall(r'(?:src|href|action)="([^"]*)"', body):
        ref = html.unescape(ref).strip()
        if not ref or ref.startswith(("#", "http:", "https:", "mailto:", "data:", "javascript:")):
            continue
        full = urljoin(url, ref).split("#")[0]
        if not full.startswith(base) or "/includes/payment.php" in full or "/logout.php" in full:
            continue
        parts = urlsplit(full)
        seen.add(parts._replace(path=quote(parts.path)).geturl())
print("\n".join(sorted(seen)))
PY
bad=0
total=0
while read -r full; do
    [ -z "$full" ] && continue
    total=$((total + 1))
    code=$(curl -s -o /dev/null -w '%{http_code}' -b "$JAR" "$full")
    case "$code" in
        200|302) ;;
        *) echo "      $code $full"; bad=$((bad + 1)) ;;
    esac
done < "$WORK/assets.txt"
[ "$bad" -eq 0 ] && pass "all $total local URLs (img/link/script/a/form) return 200/302" || fail "$bad of $total local URLs failed"

echo "== Logout and recovery"
code=$(fetch logout "$BASE/includes/logout.php")
expect_code 302 "$code" "logout redirects"
code=$(fetch cart_out "$BASE/views/cart.php")
expect_code 302 "$code" "cart requires login after logout"
expect_code 200 "$(fetch recover "$BASE/password_recovery/enter_email.php")" "GET password recovery"
fetch recover_post "$BASE/password_recovery/enter_email.php" -d "email=$USER1@example.com" -d continue=1 > /dev/null
if grep -q 'not available right now' "$PAGES/recover_post"; then
    pass "recovery shows the SMTP-not-configured message"
elif grep -q 'enter_code' "$PAGES/recover_post"; then
    pass "recovery sent a code (SMTP configured)"
elif grep -q "couldn't send the email" "$PAGES/recover_post"; then
    pass "recovery shows the send-failed message (SMTP configured but blocked)"
else
    fail "recovery page did not show the expected message"
fi
reject_body recover_post 'Fatal|Uncaught|Warning:' "recovery page has no PHP errors"

echo "== Login rate limit"
for n in 1 2 3 4 5; do fetch lock_$n "$BASE/login.php" -d "usernameEmail=$USER2" -d "password=wrong$n" -d submit=1 > /dev/null; done
fetch lock_6 "$BASE/login.php" -d "usernameEmail=$USER2" -d "password=wrong6" -d submit=1 > /dev/null
expect_body lock_6 'Too many failed attempts' "6th failed login is locked out"
code=$(fetch lock_good "$BASE/login.php" -d "usernameEmail=$USER2" -d "password=$PASS" -d submit=1)
expect_code 200 "$code" "correct password is also refused during lockout"
expect_body lock_good 'Too many failed attempts' "lockout message on correct password"

echo
echo "Pages saved in $PAGES"
if [ "$FAILS" -eq 0 ]; then echo "ALL CHECKS PASSED"; else echo "$FAILS CHECK(S) FAILED"; fi
exit "$FAILS"
