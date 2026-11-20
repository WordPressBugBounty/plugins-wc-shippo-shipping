---
name: verify-shipping
description: "End-to-end verification of WooCommerce shipping configuration -- test rates, validate settings, check zones and services. Use when: (1) user reports 'no rates at checkout', (2) verifying shipping works after configuration changes, (3) diagnosing rate calculation issues, (4) running shipping health check, (5) testing rate quotes for specific products. Works with all carrier plugins (Shippo, EasyPost, FedEx, UPS, ShipEngine, ShipStation, ShipMondo, StallionExpress, Chitchats)."
---

# Shipping Verification & Health Check

## Arguments: $ARGUMENTS

Run an end-to-end shipping health check. If `$ARGUMENTS` contains a namespace, use it. Otherwise identify the plugin automatically.

## Discover the Plugin

```bash
wp plugin list --status=active --format=csv --fields=name,title 2>&1 | grep shipping
```

Verify the plugin is active. Store the namespace for all commands.

---

## Step 1: VALIDATE

```bash
wp <NAMESPACE> validate --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

`validate` returns a list of `{validator, status, message}` records (`status` is `PASS`/`FAIL`/`WARN`/`INFO`/`PENDING`). All should show PASS. List any FAIL or WARN items (e.g. `jq -r '.[] | select(.status!="PASS")'`).

---

## Step 2: STATUS

```bash
wp <NAMESPACE> status --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

`status` returns a list of `{field, value}` records. To read a value, find the record whose `field` matches the label (e.g. `jq -r '.[] | select(.field=="Carrier") | .value'`). Check: `Plugin Version`, `Carrier`, `Sandbox Mode`, `Origin Country`/`Origin City`, `Shipping Method Instances`. Note: `status` has NO API-connectivity field — connectivity is verified separately by a live rate quote in Step 5 (a successful quote means the API is reachable).

---

## Step 3: CHECK CONFIGURATION

### Origin address
```bash
wp <NAMESPACE> settings get origin 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```
**FAIL** if origin is empty or missing.

### Boxes
```bash
wp <NAMESPACE> settings get boxes 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```
**WARN** if no boxes configured (rates may use carrier default packaging).

### Services
```bash
wp <NAMESPACE> services --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```
`services` returns a list of `{service_id, name, enabled}` records (`enabled` is the string `"yes"`/`"no"`). Count enabled with `jq '[.[] | select(.enabled=="yes")] | length'`. **WARN** if 0 services are enabled. Show enabled count vs total. (Do not use `features` for this — it reports capability flags, not service IDs.)

### Zone coverage
```bash
wp <NAMESPACE> zones 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```
Zone coverage only matters in **zone-based** mode. If the plugin runs in **global-rates**
mode (`settings get shippingZones` = `no`, and `validate`'s "Shipping Zones" check
returns PASS "Using global shipping rates"), then being absent from every WC zone is
**expected and fine** — rates still calculate. Cross-check `validate` before judging:
**FAIL** only if the plugin is in zone-based mode AND not in any zone (the #1 cause of
"no rates at checkout" for zone-based setups). The `zones` command may print "Plugin is
NOT added to any shipping zone" even in global mode — that warning is not a failure on
its own.

If you determine it IS a real gap (zone-based mode, no zone), provide fix:
```
1. Enable shipping zones:
   wp <NAMESPACE> settings set shippingZones yes

2. List zones:
   wp wc shipping_zone list --fields=id,name --format=table --user=1

3. Add plugin to a zone (replace ZONE_ID):
   wp wc shipping_zone_method create --zone_id=ZONE_ID --method_id=<NAMESPACE> --user=1

4. Verify:
   wp <NAMESPACE> zones
```

---

## Step 4: FIND A TEST PRODUCT

```bash
wp wc product list --status=publish --fields=id,name,weight --format=json --user=1 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Pick a product that has BOTH weight AND dimensions — a rate quote needs both. The
most reliable source is `products audit --detailed --format=json`: choose an id that
is NOT in `missing_weight_products` or `missing_dimensions_products`. (On large
stores `wp wc product list` can exhaust PHP memory; if it fatals, use the audit
arrays instead.) If no complete product exists, note: "Run audit-products first to
fix missing product data."

---

## Step 5: TEST DOMESTIC RATE

```bash
wp <NAMESPACE> rates quote --products=<id> --destination="<origin street>, <city>, <state> <zip>, <country>" --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Use the origin address from Step 3 as the destination for a domestic test. If origin is missing, use fallback: `"123 Main St, New York, NY 10005, US"`.

The JSON is a list of `{service, cost, days}` records. `quote` prints log/warning lines before the array, so extract robustly (e.g. `... 2>/dev/null | sed -n '/^\[/,$p' | jq .`). **PASS** if rates are returned. (`days` may be empty in sandbox — that's fine.) If you get `Error: No shipping services found...` or `No rates returned`, it is NOT a connectivity failure. Two common causes: (a) the chosen PRODUCT lacks weight/dimensions — re-pick a complete product (Step 4); or (b) the carrier doesn't cover that origin→destination route. For **aggregator carriers** (e.g. ShipStation, which fronts multiple sub-carriers/accounts) a fully complete product can still return this error purely because the linked accounts don't service that route — confirmed when `validate`'s Cart Rates shows partial coverage (e.g. "3/4 routes"). Try another destination/route before concluding rates are broken. Treat genuine "no rates for a complete product on a route the carrier should cover" as **WARN**. (`days` may be empty — that's fine.)

---

## Step 6: TEST INTERNATIONAL (optional)

If the store ships internationally:

```bash
wp <NAMESPACE> rates quote --products=<id> --destination="123 Test St, Toronto, ON M5H 2X1, CA" --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

---

## Present Summary

```
SHIPPING HEALTH CHECK
---------------------
Status:        PASS/FAIL - Plugin vN, Carrier, sandbox/live
Zones:         PASS - in N zones, or global-rates mode / FAIL - zone-based but in 0 zones
Services:      PASS - N/M enabled / WARN - 0/M enabled
Validation:    PASS - All PASS / FAIL - ValidatorName: FAIL
Rate Test:     PASS - Service: $X.XX / WARN - No rates / SKIPPED

OVERALL: PASS / FAIL -- N issues found
```

If FAIL, list fixes in priority order:
1. **[CRITICAL]** Zone fix with exact command including method_id
2. **[CRITICAL]** Origin address if missing
3. **[HIGH]** Enable services with service IDs
4. **[MEDIUM]** Any validation failures

---

## Troubleshooting: "No Rates at Checkout"

Diagnostic checklist in order:

1. **API token** -- Is it set and valid? There is no `api_connected` field; verify by running a `rates quote` (success = token works).
2. **Origin address** -- Is it configured? Rates require a ship-from address.
3. **Product data** -- Does the product have weight? Dimensions? Run `audit-products`.
4. **Zone coverage** -- Is the plugin in a shipping zone? Run `zones`.
5. **Services** -- Are services enabled? Run `services`.
6. **Boxes** -- Are boxes configured? Products must fit in at least one box.
7. **Sandbox mode** -- Test mode APIs may have limited carrier availability.
8. **Address format** -- `rates quote` needs only ZIP/postcode + country; a full street address is optional (some carriers return more rates with it, and the command warns when street/city/state are missing).

### Common Fixes

```bash
# No API connection
wp <NAMESPACE> settings set testApiToken "<token>"

# No origin
wp <NAMESPACE> settings set origin '{"address":"123 Main St","city":"SF","state":"CA","postcode":"94105","country":"US"}'

# Not in any zone
wp wc shipping_zone_method create --zone_id=0 --method_id=<NAMESPACE> --user=1

# No services enabled
wp <NAMESPACE> settings set services '{"service_id":{"enabled":true,"name":"Service Name"}}'
```
