#!/usr/bin/env bash
# Smoke test: sign in as each role and open every page within two clicks of its home.
# A page fails on HTTP 400 or higher, or on PHP error text in its HTML. Pages must also refuse the wrong person.
#   bash tools/smoke.sh
# Set CUSTOMER_ACCOUNT and CUSTOMER_PIN to include the customer. BASE overrides the app's address.
set -uo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
base="${BASE:-http://localhost/angel-laundry/}"
origin=$(printf '%s' "$base" | sed -E 's#^(https?://[^/]+).*#\1#')
basepath=${base#"$origin"}
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

php_errors='Warning</b>|Notice</b>|Deprecated</b>|Fatal error</b>|Uncaught '
pages=0
failures=0

# A page's content: it counts as a page and fails as the roles' pages do; then each "+text" must be in it and each
# "-text" must not. Pages anyone may open are checked without signing in; with as_role and as_jar set, a page is
# opened as that role, with its cookies (the customer's pages, after the customer signs in below).
as_role=public
as_jar=
public_check() {
    local path=$1 want code body="$work/public.html"
    shift
    code=$(curl -sS -o "$body" -w '%{http_code}' ${as_jar:+-b "$as_jar"} "$base$path" 2>/dev/null)
    pages=$((pages + 1))
    if [[ "$code" == "000" ]]; then
        echo "FAIL no answer ($as_role) $path"
        failures=$((failures + 1))
        return
    fi
    if ((code >= 400)); then
        echo "FAIL HTTP $code ($as_role) $path"
        failures=$((failures + 1))
        return
    fi
    if grep -Eq "$php_errors" "$body"; then
        echo "FAIL PHP error ($as_role) $path"
        failures=$((failures + 1))
    fi
    for want in "$@"; do
        if [[ "$want" == +* ]] && ! grep -Fq -- "${want:1}" "$body"; then
            echo "FAIL $as_role $path: missing ${want:1}"
            failures=$((failures + 1))
        elif [[ "$want" == -* ]] && grep -Fq -- "${want:1}" "$body"; then
            echo "FAIL $as_role $path: still has ${want:1}"
            failures=$((failures + 1))
        fi
    done
}
# The project's notes (README.md, PRODUCT.md, DESIGN.md) are not for the web: .htaccess refuses .md files.
for path in README.md PRODUCT.md DESIGN.md; do
    code=$(curl -sS -o /dev/null -w '%{http_code}' "$base$path" 2>/dev/null)
    if [[ "$code" != "403" && "$code" != "404" ]]; then
        echo "FAIL served $path (HTTP $code)"
        failures=$((failures + 1))
    fi
done
# Pages refuse the wrong person: someone signed out is sent to sign in (302) and the customer lookup tells them to sign
# in first (401); staff get "no access" (403) on the owner's pages (in the staff part below). $3 is the cookie jar of
# who asks; without one, they are signed out.
refuse_check() {
    local code who=${3:+$(basename "$3" .jar)}
    code=$(curl -sS -o /dev/null -w '%{http_code}' ${3:+-b "$3"} "$base$2" 2>/dev/null)
    if [[ "$code" != "$1" ]]; then
        echo "FAIL HTTP $code (${who:-signed out}) $2: should be $1"
        failures=$((failures + 1))
    fi
}
for path in staff/ owner/; do
    refuse_check 302 "$path"
done
refuse_check 401 'api/customer-lookup.php?contact=09171234567'
# The sign-in page ends with only the shop's contact icons: no name, address, hours or rules link, and no line under
# its heading (since 2026-12-10). On a phone the shop's front shows behind its top (body class signin-photo). The
# rules page ends the same way, without the photo, and links into the app: "Check my laundry" for someone who isn't
# signed in.
public_check index.php '+href="tel:+639561922900"' '+href="mailto:angelslaundry.dasma@gmail.com"' \
    '+href="https://www.facebook.com/angelslaundry.langkaan1"' '-LRJ Apartment' '-class="shop-name"' '-rules.php' \
    '-See if your laundry is ready' '+<body class="layout-public signin-photo">'
public_check rules.php '+id="rules"' '+id="reminders"' '+Laundry rules' '+Laundry reminders' '-disposed' '-FB page' \
    '+href="tel:+639561922900"' '-LRJ Apartment' '-class="shop-name"' '-signin-photo' \
    "+<a class=\"back-link\" href=\"${basepath}index.php\">" '+Check my laundry</a>'
public_check login.php '-Check your laundry here' '-<a class="entry-logo"' '-signin-photo'

roles=(owner staff)
if [[ -n "${CUSTOMER_ACCOUNT:-}" ]]; then
    roles+=(customer)
fi

for role in "${roles[@]}"; do
    jar="$work/$role.jar"
    if ! bash "$here/signin.sh" "$role" "$jar" > "$work/signin.log" 2>&1; then
        echo "FAIL could not sign in as $role: $(tail -n 1 "$work/signin.log")"
        failures=$((failures + 1))
        continue
    fi
    case "$role" in
        owner) home="${basepath}owner/" ;;
        staff) home="${basepath}staff/" ;;
        customer) home="${basepath}customer/" ;;
    esac

    # Breadth-first from the home page. Each URL is opened once, and each path (the URL
    # without its query string) at most 3 times, so long lists don't run on forever.
    declare -A seen=() opened=()
    seen[$home]=1
    opened[$home]=1
    queue=("$home|0")
    while ((${#queue[@]} > 0)); do
        item=${queue[0]}
        queue=("${queue[@]:1}")
        url=${item%|*}
        depth=${item##*|}

        body="$work/page.html"
        code=$(curl -sS -L -o "$body" -w '%{http_code}' -b "$jar" -c "$jar" "$origin$url" 2>/dev/null)
        pages=$((pages + 1))
        if [[ "$code" == "000" ]]; then
            echo "FAIL no answer ($role) $url"
            failures=$((failures + 1))
            continue
        fi
        if ((code >= 400)); then
            echo "FAIL HTTP $code ($role) $url"
            failures=$((failures + 1))
            continue
        fi
        if grep -Eq "$php_errors" "$body"; then
            echo "FAIL PHP error ($role) $url"
            grep -Eo ".{0,60}($php_errors).{0,140}" "$body" | head -n 2 | sed 's/^/     /'
            failures=$((failures + 1))
        fi
        if ((depth >= 2)); then
            continue
        fi

        while IFS= read -r href; do
            href=${href//&amp;/&}
            href=${href%%#*}
            if [[ "$href" == "$origin"* ]]; then
                href=${href#"$origin"}
            fi
            [[ -n "$href" && "$href" == "$basepath"* ]] || continue
            [[ "$href" == *logout* ]] && continue
            [[ "$href" == "${basepath}assets/"* ]] && continue
            [[ "${href%%\?*}" =~ \.(css|js|png|webp|ico|woff2|svg|jpg)$ ]] && continue
            [[ -n "${seen[$href]:-}" ]] && continue
            path=${href%%\?*}
            ((${opened[$path]:-0} >= 3)) && continue
            seen[$href]=1
            opened[$path]=$((${opened[$path]:-0} + 1))
            queue+=("$href|$((depth + 1))")
        done < <(grep -o 'href="[^"]*"' "$body" | sed 's/^href="//; s/"$//')
    done
    unset seen opened

    # My laundry has no foot: the customer reads the shop's contacts and rules on their own e-receipt, which keeps
    # them (since 2026-12-10). The rules page leads a signed-in customer back to My laundry.
    if [[ "$role" == customer ]]; then
        as_role=customer as_jar=$jar public_check customer/ '-href="tel:' '-mailto:' '-rules.php' '-class="shop"'
        own=$(grep -o 'customer/receipt.php?id=[0-9]*' "$work/public.html" | head -n 1)
        if [[ -n "$own" ]]; then
            as_role=customer as_jar=$jar public_check "$own" '+href="tel:+639561922900"' '+<section class="receipt-conditions"' \
                "+href=\"${basepath}rules.php\"" '+LRJ Apartment'
        else
            echo "FAIL customer: no e-receipt link on My laundry to check"
            failures=$((failures + 1))
        fi
        as_role=customer as_jar=$jar public_check rules.php "+<a class=\"back-link\" href=\"${basepath}customer/\">" '+My laundry</a>' '-Check my laundry'
    fi
    # The Orders tabs: staff/ opens In Progress, ?show= another, a stray value or a forged list
    # In Progress; a search opens none; the order details' back arrow opens the tab staff last opened.
    if [[ "$role" == staff ]]; then
        for path in owner/ owner/staff.php owner/prices.php; do
            refuse_check 403 "$path" "$jar"
        done
        as_role=staff as_jar=$jar public_check staff/ "+href=\"${basepath}staff/\" aria-current=\"page\"><b>" '+id="in-progress"' '-id="ready-for-pickup"'
        as_role=staff as_jar=$jar public_check 'staff/?show=nope' "+href=\"${basepath}staff/\" aria-current=\"page\"><b>"
        as_role=staff as_jar=$jar public_check 'staff/?show%5B%5D=x' "+href=\"${basepath}staff/\" aria-current=\"page\"><b>"
        as_role=staff as_jar=$jar public_check 'staff/?q=a' '+Search results' '-aria-current="page"><b>'
        as_role=staff as_jar=$jar public_check 'staff/?show=ready-for-pickup' \
            "+href=\"${basepath}staff/?show=ready-for-pickup\" aria-current=\"page\"><b>" '+id="ready-for-pickup"' '-id="in-progress"'
        order=$(grep -o 'orders/view.php?id=[0-9]*' "$work/public.html" | head -n 1)
        if [[ -n "$order" ]]; then
            as_role=staff as_jar=$jar public_check "$order" "+appbar-back\" href=\"${basepath}staff/?show=ready-for-pickup\""
            # The counter's e-receipt of an order keeps the shop's address and hours and lists the conditions (SRS p.6),
            # without its contact icons or the rules link.
            as_role=staff as_jar=$jar public_check "staff/receipt.php?id=${order##*=}" '+LRJ Apartment' '+<p>Open 7:00' \
                '+<section class="receipt-conditions"' '-href="tel:' '-rules.php'
        fi
        # A self-service sale's counter e-receipt lists its conditions too, without the contact icons or links.
        as_role=staff as_jar=$jar public_check 'orders/?show=self-service'
        sale=$(grep -o 'is-sale"><a href="[^"]*orders/view.php?id=[0-9]*' "$work/public.html" | head -n 1)
        if [[ -n "$sale" ]]; then
            as_role=staff as_jar=$jar public_check "staff/receipt.php?id=${sale##*=}" '+Self-service sale' '+LRJ Apartment' \
                '+<section class="receipt-conditions"' '-href="tel:' '-rules.php' '-Self-service guidelines'
        else
            echo "note: no self-service sale in the history's Self-service sales tab, so its e-receipt went unchecked"
        fi
        # Paying by Cash or GCash: the sale forms ask "Paid by", with no "All cash" button.
        as_role=staff as_jar=$jar public_check staff/order-new.php '+<legend data-pay-by>Paid by</legend>' \
            '+<input type="radio" name="paid_by" value="cash" required> Cash</label>' '+value="both" required> Cash + GCash</label>' \
            '+<div class="pay-both" data-pay-both hidden>' '-data-fill' '-All cash'
        as_role=staff as_jar=$jar public_check staff/selfservice-new.php '+<input type="radio" name="paid_by" value="gcash" required> GCash</label>' \
            '+<div class="field" data-pay-ref hidden>' '-data-fill'
    fi
    # The owner's Not yet claimed has the same tabs; the dashboard's Overdue tile opens its tab.
    if [[ "$role" == owner ]]; then
        as_role=owner as_jar=$jar public_check 'owner/open.php?show=overdue' \
            "+href=\"${basepath}owner/open.php?show=overdue\" aria-current=\"page\"><b>" '+id="overdue"'
        as_role=owner as_jar=$jar public_check owner/ '-open.php#overdue'
    fi
    # Order history's tabs: orders/ opens Orders, ?show=self-service the sales, a stray value
    # Orders; a day keeps the tab; a search by name opens none and Show all returns to its tab; the pages keep the tab.
    if [[ "$role" == staff || "$role" == owner ]]; then
        as_role=$role as_jar=$jar public_check orders/ "+href=\"${basepath}orders/\" aria-current=\"page\"><b>" \
            '+id="history-title">Orders</h2>' '-order-card-code is-sale' '+Dropped off on'
        as_role=$role as_jar=$jar public_check 'orders/?show=nope' "+href=\"${basepath}orders/\" aria-current=\"page\"><b>"
        as_role=$role as_jar=$jar public_check 'orders/?show=self-service' "+href=\"${basepath}orders/?show=self-service\" aria-current=\"page\"><b>" \
            '+id="history-title">Self-service sales</h2>' '-<h3 class="order-card-code"><a' '+<input type="hidden" name="show" value="self-service">' '+Sold on'
        if grep -Fq 'rel="next"' "$work/public.html"; then
            as_role=$role as_jar=$jar public_check 'orders/?show=self-service&page=2' "+href=\"${basepath}orders/?show=self-service\" rel=\"prev\""
        fi
        as_role=$role as_jar=$jar public_check 'orders/?show=self-service&date=2026-12-09' '+Search results' \
            "+href=\"${basepath}orders/?show=self-service&amp;date=2026-12-09\" aria-current=\"page\"><b>" "+href=\"${basepath}orders/?show=self-service\">Show all</a>"
        as_role=$role as_jar=$jar public_check 'orders/?show=self-service&q=a' '+Search results' '-aria-current="page"><b>' \
            '-order-card-code is-sale' "+href=\"${basepath}orders/?show=self-service\">Show all</a>"
        # A sale opened from the history goes back to it as it was shown, with History lit (since 2026-12-10), also
        # when staff come back from its e-receipt. Staff have the top bar's arrow; the owner, the Back link.
        as_role=$role as_jar=$jar public_check 'orders/?show=self-service'
        sale=$(grep -o 'orders/view.php?id=[0-9]*&amp;from=history' "$work/public.html" | head -n 1)
        if [[ -n "$sale" ]]; then
            sale=$(printf '%s' "$sale" | sed 's/&amp;/\&/g')
            back=$([[ "$role" == staff ]] && echo appbar-back || echo back-link)
            as_role=$role as_jar=$jar public_check "$sale" "+$back\" href=\"${basepath}orders/?show=self-service\"" \
                "+href=\"${basepath}orders/index.php\" aria-current=\"page\"" '+Back to Order history'
            as_role=$role as_jar=$jar public_check "${sale%%&*}" "+$back\" href=\"${basepath}orders/?show=self-service\""
            if [[ "$role" == staff ]]; then
                as_role=staff as_jar=$jar public_check "staff/receipt.php?${sale#*\?}" "+href=\"${basepath}orders/index.php\" aria-current=\"page\""
            fi
        else
            echo "FAIL $role: no card in the history's Self-service sales tab opens its details from the history"
            failures=$((failures + 1))
        fi
    fi
done

if ((failures > 0)); then
    echo "SMOKE FAILED ($failures problem(s), $pages pages)"
    exit 1
fi
echo "SMOKE PASS ($pages pages)"
