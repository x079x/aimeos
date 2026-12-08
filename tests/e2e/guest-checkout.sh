#!/bin/bash
# usage: checkout.sh BASE STORE PRODID QTY STATE COUNTRY  -> places a COD order as a guest (no confirm page visit)
BASE=$1; S=$2; PID=$3; Q=$4; ST=$5; C=${6:-PS}; JAR=$(mktemp)
tok(){ grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
T=$(curl -s -b $JAR -c $JAR "$BASE/ar/$S" | tok)
curl -s -o /dev/null -b $JAR -c $JAR -X POST "$BASE/ar/$S/shop/basket" --data-urlencode "_token=$T" -d "b_action=add" -d "b_prod[0][prodid]=$PID" -d "b_prod[0][quantity]=$Q"
T=$(curl -s -b $JAR -c $JAR "$BASE/ar/$S/shop/checkout/address" | tok)
D=$(curl -s -b $JAR -c $JAR -L -X POST "$BASE/ar/$S/shop/checkout/delivery" --data-urlencode "_token=$T" -d "ca_paymentoption=null" -d "ca_deliveryoption=like" \
 --data-urlencode "ca_payment[order.address.firstname]=زبون" --data-urlencode "ca_payment[order.address.lastname]=تجربة" \
 -d "ca_payment[order.address.mobile]=0599000000" -d "ca_payment[order.address.countryid]=$C" -d "ca_payment[order.address.state]=$ST" \
 --data-urlencode "ca_payment[order.address.city]=مدينة" --data-urlencode "ca_payment[order.address.address1]=شارع رئيسي" -d "ca_payment[order.address.languageid]=ar")
DID=$(echo "$D" | grep -o 'name="c_deliveryoption"[^>]*value="[0-9]*"' | grep -o '[0-9]*"$' | tr -d '"' | head -1)
[ -z "$DID" ] && DID=$(echo "$D" | tr '\n' ' ' | grep -o 'name="c_deliveryoption" value="[0-9]*"' | grep -o '[0-9]*' | head -1)
echo "delivery options: $(echo "$D" | grep -o '<h2>[^<]*</h2>' | tr '\n' ' ') -> id=$DID"
P=$(curl -s -b $JAR -c $JAR -L -X POST "$BASE/ar/$S/shop/checkout/payment" --data-urlencode "_token=$(echo "$D" | tok)" -d "c_deliveryoption=$DID")
PAYID=$(echo "$P" | tr '\n' ' ' | grep -o 'name="c_paymentoption" value="[0-9]*"' | grep -o '[0-9]*' | head -1)
SUM=$(curl -s -b $JAR -c $JAR -L -X POST "$BASE/ar/$S/shop/checkout/summary" --data-urlencode "_token=$(echo "$P" | tok)" -d "c_paymentoption=$PAYID")
echo "summary: $(echo "$SUM" | tr '\n' ' ' | sed 's/<[^>]*>/ /g' | grep -o 'المجموع الفرعي.\{0,120\}' | tr -s ' ' | head -c 160)"
curl -s -o /dev/null -w "process: %{http_code}\n" -b $JAR -c $JAR -L -X POST "$BASE/ar/$S/shop/checkout/process" --data-urlencode "_token=$(echo "$SUM" | tok)" -d "cs_order=1" -d "cs_option_terms=1" -d "cs_option_terms_value=1"
rm -f $JAR
