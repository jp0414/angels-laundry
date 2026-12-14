#!/usr/bin/env bash
# Sign in with curl and keep the session in a cookie jar, for the smoke test and screenshots.
#   bash tools/signin.sh owner|staff|customer <cookie-jar>
# Owner and staff use the dev logins. A customer needs CUSTOMER_ACCOUNT and CUSTOMER_PIN set.
# BASE overrides the app's address (default http://localhost/angel-laundry/).
set -euo pipefail

role="${1:-}"
jar="${2:-}"
base="${BASE:-http://localhost/angel-laundry/}"

if [[ -z "$role" || -z "$jar" ]]; then
    echo "Usage: bash tools/signin.sh owner|staff|customer <cookie-jar>" >&2
    exit 2
fi

case "$role" in
    owner)
        page='login.php'
        fields=(--data-urlencode 'username=owner' --data-urlencode 'password=angel-owner-2026')
        ;;
    staff)
        page='login.php'
        fields=(--data-urlencode 'username=staff' --data-urlencode 'password=angel-staff-2026')
        ;;
    customer)
        if [[ -z "${CUSTOMER_ACCOUNT:-}" || -z "${CUSTOMER_PIN:-}" ]]; then
            echo "Set CUSTOMER_ACCOUNT and CUSTOMER_PIN to sign in as a customer." >&2
            exit 2
        fi
        page=''
        fields=(--data-urlencode "account_no=$CUSTOMER_ACCOUNT" --data-urlencode "pin=$CUSTOMER_PIN")
        ;;
    *)
        echo "Unknown role: $role (use owner, staff or customer)" >&2
        exit 2
        ;;
esac

# Start from an empty jar, so an old session can't answer for this one.
: > "$jar"

form=$(curl -sS -c "$jar" -b "$jar" "$base$page")
token=$(printf '%s' "$form" | grep -o 'name="token" value="[^"]*"' | head -n 1 | sed 's/.*value="//; s/"$//' || true)
if [[ -z "$token" ]]; then
    echo "No form token on $base$page" >&2
    exit 1
fi

code=$(curl -sS -o /dev/null -w '%{http_code}' -c "$jar" -b "$jar" \
    --data-urlencode "token=$token" "${fields[@]}" "$base$page")
if [[ "$code" != "302" ]]; then
    echo "Signing in as $role got HTTP $code, expected 302." >&2
    exit 1
fi
echo "Signed in as $role."
