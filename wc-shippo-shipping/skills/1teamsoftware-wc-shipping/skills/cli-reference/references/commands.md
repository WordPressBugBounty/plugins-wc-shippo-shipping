# Shipping CLI Commands - Full Reference

## Table of Contents

1. [System Commands](#system-commands)
2. [Settings Commands](#settings-commands)
3. [Product Commands](#product-commands)
4. [Rate Commands](#rate-commands)
5. [Box Commands (PRO)](#box-commands-pro)
6. [Shipping Operation Commands (PRO)](#shipping-operation-commands-pro)
7. [License Commands (PRO)](#license-commands-pro)

---

## System Commands

### `wp <NAMESPACE> status`

Plugin status: version, carrier, sandbox/debug/cache flags, live rates, origin, shipping method instance count, and multi-vendor platform detection.

**Arguments:** `--format=table|json|csv|yaml|count`

**JSON output shape:** A flat list of `{field, value}` records (no nesting, no booleans, no arrays). The `field` keeps the human label and `value` is its string value:
```json
[
  {"field": "Plugin Version", "value": "2.4.8"},
  {"field": "Carrier", "value": "Shippo"},
  {"field": "Sandbox Mode", "value": "Yes"},
  {"field": "Debug Mode", "value": "No"},
  {"field": "Cache", "value": "Yes"},
  {"field": "Live Rates", "value": "Yes"},
  {"field": "Origin Country", "value": "US"},
  {"field": "Origin City", "value": "San Francisco"},
  {"field": "Shipping Method Instances", "value": "2"},
  {"field": "Multi-Vendor Platform", "value": "None"}
]
```

To read a single value, find the record whose `"field"` matches the label and read its `"value"` (e.g. `jq -r '.[] | select(.field=="Carrier") | .value'`).

> There is NO dedicated API-connectivity field in `status`. To check whether the carrier API is reachable, run `rates quote` and treat a successful response as "connected" (see the connectivity note in the verify/configure skills). `boxes types` is NOT a connectivity check — it only confirms the carrier adapter initialized (i.e. credentials are configured) and returns the static package-type catalog.

**Table columns:** Field, Value

**Example:**
```bash
wp <NAMESPACE> status --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

---

### `wp <NAMESPACE> validate`

Run all configuration validators and report PASS/FAIL/WARN for each.

**Arguments:** `--format=table|json|csv|yaml|count`

**JSON output shape:** A flat list of `{validator, status, message}` records. `status` is one of `PASS`, `FAIL`, `WARN`, `INFO`, `PENDING`:
```json
[
  {"validator": "api_token", "status": "PASS", "message": "API token is configured"},
  {"validator": "origin_address", "status": "PASS", "message": "Origin address is set"},
  {"validator": "boxes", "status": "WARN", "message": "No boxes configured"},
  {"validator": "services", "status": "FAIL", "message": "No services enabled"}
]
```

The command exits with code 1 if any validator reports FAIL. To find failures: `jq -r '.[] | select(.status=="FAIL")'`.

**Table columns:** Validator, Status, Message

---

### `wp <NAMESPACE> features`

List carrier capability flags. Each feature is checked via a `has{FeatureName}Feature` filter hook.

**Arguments:** `--format=table|json|csv|yaml|count`

**JSON output shape:** A flat list of `{feature, supported}` records (`supported` is the string `"yes"`/`"no"`, not a boolean; no `carrier` key, no nesting). Feature names are PascalCase. The full set of feature names: `Sandbox`, `ShipmentDate`, `GetRates`, `CreateShipment`, `BuyShipment`, `RefundShipment`, `CancelShipment`, `ReturnLabel`, `CreateOrder`, `GetOrder`, `CreateManifest`, `AddressValidation`, `UseSellerAddress`, `Insurance`, `Signature`, `Alcohol`, `DryIce`, `COD`, `SaturdayDelivery`, `HoldForPickup`, `Tariff`, `CustomItems`, `GetShipments`, `GetShipment`, `LinkShipment`.

```json
[
  {"feature": "Sandbox", "supported": "yes"},
  {"feature": "GetRates", "supported": "yes"},
  {"feature": "CreateShipment", "supported": "yes"},
  {"feature": "BuyShipment", "supported": "yes"},
  {"feature": "Insurance", "supported": "yes"},
  {"feature": "Signature", "supported": "yes"},
  {"feature": "SaturdayDelivery", "supported": "no"}
]
```

To check one feature: `jq -r '.[] | select(.feature=="GetRates") | .supported'`.

> `features` reports capability booleans only — it does NOT list carrier service IDs. To discover service IDs, use `services` (below).

**Table columns:** Feature, Supported

---

### `wp <NAMESPACE> services`

List carrier service IDs from the adapter's static catalog along with their enabled status in plugin settings. This is the correct way to discover valid service IDs for `settings set services`.

**Arguments:** `--format=table|json|csv|yaml|count`

**JSON output shape:** A flat list of `{service_id, name, enabled}` records (`enabled` is the string `"yes"`/`"no"`, not a boolean). `service_id` is the real carrier service ID to pass to `settings set services`:
```json
[
  {"service_id": "usps_ground_advantage", "name": "USPS Ground Advantage", "enabled": "yes"},
  {"service_id": "usps_priority", "name": "USPS Priority", "enabled": "no"},
  {"service_id": "usps_priority_express", "name": "USPS Priority Express", "enabled": "no"}
]
```

To discover service IDs, iterate the records and read `"service_id"` (e.g. `jq -r '.[].service_id'`).

**Table columns:** Service ID, Service Name, Enabled

**Example:**
```bash
wp <NAMESPACE> services --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

---

### `wp <NAMESPACE> zones`

List WooCommerce shipping zones showing where the plugin is active.

**Arguments:** `--format=table|json|csv|yaml|count`

**JSON output shape:** A flat list of zone records. `zone_locations` is a comma-joined string, `plugin_active` is the string `"yes"`/`"no"`, and `instance_id`/`method_id` are `"-"` when the plugin is not on that zone:
```json
[
  {
    "zone_id": 1,
    "zone_name": "United States",
    "zone_locations": "US",
    "plugin_active": "yes",
    "instance_id": 3,
    "method_id": "wc-shippo-shipping-pro"
  },
  {
    "zone_id": 0,
    "zone_name": "Rest of World",
    "zone_locations": "",
    "plugin_active": "no",
    "instance_id": "-",
    "method_id": "-"
  }
]
```

Zones where `plugin_active` is `"no"` get no rates from this plugin at checkout. The command reliably reports `zone_id`, `zone_name`, `zone_locations`, `plugin_active`, `instance_id`, and `method_id` for each zone. An actionable `WP_CLI::warning` line (which may include a fix command + `method_id`) can also be printed to stderr separately from the JSON array, but it is not guaranteed to appear.

---

## Settings Commands

### `wp <NAMESPACE> settings list`

List all plugin settings. Sensitive keys (API tokens, license key) are redacted.

**Arguments:**
- `--instance=<id>` — Show settings for a specific shipping method (zone) instance
- `--format=table|json`

**JSON output shape:** A flat list of `{key, value}` records (idiomatic, like `wp option list`). Only ASSOCIATIVE (string-keyed) arrays are flattened with bracket notation (e.g. `origin` -> `origin[country]`). NON-associative (sequential/numeric-keyed) arrays — such as `boxes`, `notifyForStatus`, or any list-shaped setting — are NOT flattened; they are emitted as a single record whose `value` is a JSON-encoded blob (the whole array serialized into the string). Sensitive values (API tokens, license key) show as `"[REDACTED]"`:
```json
[
  {"key": "sandbox", "value": "yes"},
  {"key": "testApiToken", "value": "[REDACTED]"},
  {"key": "origin[country]", "value": "US"},
  {"key": "notifyForStatus", "value": "[\"any\",\"delivered\"]"},
  {"key": "boxes", "value": "[{\"enabled\":\"yes\",\"boxName\":\"Small Box\",...}]"}
]
```

---

### `wp <NAMESPACE> settings get <key>`

Get a specific setting value.

**Arguments:**
- `<key>` — Setting key (e.g., `origin`, `boxes`, `services`, `sandbox`, `testApiToken`)
- `--raw` — Show actual value (API tokens show `********` by default)
- `--instance=<id>` — Get per-zone instance setting

**Example:**
```bash
wp <NAMESPACE> settings get origin
wp <NAMESPACE> settings get boxes
wp <NAMESPACE> settings get sandbox
wp <NAMESPACE> settings get testApiToken --raw
```

---

### `wp <NAMESPACE> settings set <key> <value>`

Set a setting value.

**Arguments:**
- `<key>` — Setting key
- `<value>` — Value to set (JSON for complex settings)
- `--instance=<id>` — Set per-zone instance setting

**Common settings:**

| Key | Value Type | Description |
|---|---|---|
| `testApiToken` | string | Sandbox/test API key (Shippo example — keys vary per carrier, see note below) |
| `liveApiToken` | string | Production API key (Shippo example — keys vary per carrier, see note below) |
| `sandbox` | `yes`\|`no` | Use test or live API key |
| `enableLiveShippingRates` | `yes`\|`no` | Enable live rate calculation |
| `shippingZones` | `yes`\|`no` | Enable per-zone configuration |
| `debug` | `yes`\|`no` | Log rate requests/responses |
| `priceAdjustment` | number | Fixed amount added to every quoted rate (negative to discount) |
| `priceAdjustmentPercent` | number | Multiplier applied to every quoted rate (e.g. `1.10` = +10%) |
| `origin` | JSON object | Origin address |
| `boxes` | JSON array | Box configuration |
| `services` | JSON object | Service configuration |

The API-credential setting keys differ per carrier. Shippo uses `testApiToken` / `liveApiToken`, while others such as ShipStation use an `apiKey` + `apiSecret` pair. The reliable way to see a plugin's exact keys is `wp <NAMESPACE> settings list`.

**Origin JSON shape:**
```json
{
  "name": "Company Name",
  "address": "123 Main St",
  "city": "San Francisco",
  "state": "CA",
  "postcode": "94105",
  "country": "US",
  "phone": "+1 555 123 4567",
  "email": "ship@example.com"
}
```

**Box JSON shape** (array of objects):
```json
[
  {
    "enabled": "yes",
    "boxName": "Small Box",
    "type": "parcel",
    "length": "8",
    "width": "6",
    "height": "4",
    "weight": "0.5",
    "maxweight": "20"
  }
]
```

Field definitions:
- `enabled` — "yes" or "no"
- `boxName` — Human-readable label
- `type` — Carrier-specific type ID (from `boxes presets`) or `"parcel"` for generic
- `length`, `width`, `height` — Outer dimensions in store dimension unit
- `weight` — Empty box weight in store weight unit
- `maxweight` — Max contents weight in store weight unit (optional)

**Services JSON shape** (keyed object):
```json
{
  "usps_ground_advantage": {"enabled": true, "name": "USPS Ground Advantage"},
  "usps_priority": {"enabled": true, "name": "USPS Priority"}
}
```

**Example:**
```bash
wp <NAMESPACE> settings set origin '{"name":"Co","address":"123 Main St","city":"SF","state":"CA","postcode":"94105","country":"US"}'
wp <NAMESPACE> settings set testApiToken "shippo_test_abc123"
wp <NAMESPACE> settings set sandbox yes
wp <NAMESPACE> settings set boxes '[{"enabled":"yes","boxName":"Small","type":"parcel","length":"8","width":"6","height":"4","weight":"0.5","maxweight":"20"}]'
wp <NAMESPACE> settings set services '{"usps_priority":{"enabled":true,"name":"USPS Priority"}}'
wp <NAMESPACE> settings set boxes '[...]' --instance=3
```

---

## Product Commands

### `wp <NAMESPACE> products audit`

Check product shipping readiness.

**Arguments:**
- `--detailed` — Include lists of specific products with missing data
- `--limit=<count>` — Maximum products in the detailed lists. Default: 500. Use `0` for unlimited. **On large catalogs the detailed product arrays are silently truncated to 500 unless you raise or remove this limit.**
- `--format=table|json`

**JSON output shape:**
```json
{
  "units": {"weight": "lbs", "dimension": "in"},
  "total_products": 150,
  "products_with_weight": 140,
  "products_with_dimensions": 130,
  "products_missing_weight": 10,
  "products_missing_dimensions": 20,
  "products_complete": 125,
  "completeness_pct": 83.3,
  "weight_range": {"min": "0.1", "max": "45", "avg": "5.2"},
  "dimension_range": {"min_length": "2", "max_length": "36", "min_width": "2", "max_width": "24", "min_height": "1", "max_height": "18"},
  "missing_weight_products": [{"id": 9405, "name": "Widget", "sku": "WDG-1", "type": "simple"}],
  "missing_dimensions_products": [{"id": 9406, "name": "Gadget", "sku": "GDT-1", "type": "simple"}],
  "suspicious_data_products": [{"id": 9410, "name": "Laptop", "sku": "LAP-1", "weight": 500, "length": 100, "width": 80, "height": 50, "issues": ["weight_exceeds_70lbs", "dimension_exceeds_72in", "dimension_exceeds_72in", "dimension_exceeds_72in"]}]
}
```

The suspicious-data heuristic is per-value, not girth-based: a product is flagged when its weight exceeds 70 lbs (32 kg on metric stores) OR any single dimension (length, width, or height) exceeds 72 in (183 cm on metric stores). It does NOT compute girth (e.g. 108 in). Each violation appends an `issues` string of the form `weight_exceeds_<threshold><unit>` or `dimension_exceeds_<threshold><unit>` (one per offending dimension, so a duplicate `dimension_exceeds_72in` can appear up to three times).

Without `--detailed`, the product arrays are omitted (only counts returned). The per-product lists (`missing_weight_products`, `missing_dimensions_products`, `suspicious_data_products`) appear only with `--format=json`; in table mode `--detailed` returns only the summary.

---

### `wp <NAMESPACE> products stats`

Product dimension/weight statistics with size distribution.

**Arguments:** `--format=table|json`

**JSON output shape:**
```json
{
  "units": {"weight": "lbs", "dimension": "in"},
  "summary": {
    "total_physical": 150,
    "with_complete_data": 125,
    "weight": {"min": "0.1", "max": "45", "avg": "5.2"},
    "dimensions": {"min_length": "2", "max_length": "36", "min_width": "2", "max_width": "24", "min_height": "1", "max_height": "18"}
  },
  "size_distribution": [
    {"category": "tiny", "threshold": "<100 cu in", "count": 30, "pct": 20},
    {"category": "small", "threshold": "100-500 cu in", "count": 50, "pct": 33},
    {"category": "medium", "threshold": "500-2000 cu in", "count": 45, "pct": 30},
    {"category": "large", "threshold": "2000-8000 cu in", "count": 20, "pct": 13},
    {"category": "oversized", "threshold": ">8000 cu in", "count": 5, "pct": 3}
  ],
  "top_products_by_volume": [
    {"id": 9410, "name": "Large Item", "length": "36", "width": "24", "height": "18", "weight": "45", "volume": 15552}
  ]
}
```

---

### `wp <NAMESPACE> products fit-box`

Test how many products fit inside a box with given dimensions.

**Arguments:**
- `--length=<L>` — Box length
- `--width=<W>` — Box width
- `--height=<H>` — Box height
- `--format=table|json`

Uses dimension rotation (sorted dimensions comparison) to check fit.

**JSON output shape:**
```json
{
  "box_dimensions": {"length": "12", "width": "8", "height": "6"},
  "total_products_with_dims": 130,
  "products_fit": 110,
  "coverage_pct": 84.6,
  "unfit_products_sample": [
    {"id": 9410, "name": "Large Item", "length": "36", "width": "24", "height": "18", "volume": 15552}
  ]
}
```

---

### `wp <NAMESPACE> products orders`

Order shipping analysis for understanding multi-item patterns.

**Arguments:**
- `--limit=<n>` — Maximum orders scanned. Default: 1000. Use `0` for unlimited. When the cap is hit the command prints a `Warning:` line and results may be truncated; raise `--limit` or use `--limit=0` for the full set.
- `--since=<YYYY-MM-DD>` — Only analyze orders created on or after this date.
- `--format=table|json`

**Example:**
```bash
wp <NAMESPACE> products orders --limit=5000 --since=2025-01-01
```

**JSON output shape:**
```json
{
  "order_count": 500,
  "date_range": {"from": "2025-01-01", "to": "2026-06-01"},
  "item_count_distribution": [
    {"items": 1, "count": 300, "pct": 60},
    {"items": 2, "count": 100, "pct": 20},
    {"items": 3, "count": 50, "pct": 10},
    {"items": "4+", "count": 50, "pct": 10}
  ],
  "top_destinations": [
    {"state": "CA", "count": 150, "pct": 30},
    {"state": "NY", "count": 100, "pct": 20}
  ],
  "domestic_vs_international": {"domestic": 450, "international": 50},
  "largest_multi_item_orders": [
    {"order_id": 12345, "items": 5, "total_volume": 3500, "total_weight": 12.5}
  ]
}
```

`largest_multi_item_orders` selects the orders with the highest item count (sorted by `items` descending), NOT by total volume or weight. `total_volume` and `total_weight` are reported for each selected order but are not the selection criteria.

---

## Rate Commands

### `wp <NAMESPACE> rates get --order=<id>`

List saved/cached rates for an order.

**Arguments:**
- `--order=<id>` — (Required) WooCommerce order ID
- `--format=table|json|csv|yaml|count`

**JSON output shape:** A flat list of `{service, cost, days}` records (same shape as `rates quote`):
```json
[
  {"service": "USPS Ground Advantage", "cost": "20.44", "days": "3-5"},
  {"service": "USPS Priority Mail", "cost": "56.14", "days": ""}
]
```

**Table columns:** Service, Cost, Days

---

### `wp <NAMESPACE> rates quote`

Get live rate quotes from the carrier API.

**Arguments:**
- `--products=<ids>` — Product IDs with optional quantities: `9405` or `9405:3` or `9405:2,9406:1` (max 1000 per item)
- `--destination="<address>"` — Destination address: `"123 Main St, City, State ZIP, Country"`. Only ZIP/postcode and country are required; street, city, and state are recommended for accuracy but only produce warnings if missing.
- `--vendor=<id>` — Vendor ID for multi-vendor setups
- `--timeout=<seconds>` — PHP execution time limit for rate retrieval. Default: 30. Use `0` for unlimited.
- `--format=table|json|csv|yaml|count`

**JSON output shape:** `quote` always prints a human-readable log line (`Quoting rates for ...`) to STDOUT — via `WP_CLI::log`, NOT stderr — immediately BEFORE the JSON array, and may also print one or more `Warning:` lines (these go to stderr). Because the log line shares STDOUT with the array, redirecting stderr away (`2>/dev/null`) does NOT remove it. Do NOT assume the output starts with `[`. Extract the JSON robustly by capturing from the first `[` through the matching trailing `]` — e.g. `... --format=json 2>/dev/null | sed -n '/^\[/,$p' | jq .` (the `sed` drops everything before the first line beginning with `[`). The array is a flat list of `{service, cost, days}` records (lowercase keys):

```json
[
    {
        "service": "USPS Ground Advantage",
        "cost": "20.44",
        "days": "3-5"
    },
    {
        "service": "USPS Priority Mail",
        "cost": "56.14",
        "days": ""
    }
]
```

**Table columns:** Service, Cost, Days

---

## Box Commands (PRO)

> **PRO plugin only.** The `boxes` command is registered by the PRO plugin (not the free plugin), so it does not exist on a free install. However, within the PRO plugin it is registered BEFORE the license-activation gate — so `boxes presets` and `boxes types` work even when the PRO license is not active. Do not treat `boxes` as requiring an active license.

### `wp <NAMESPACE> boxes presets`

List carrier box presets with dimensions. Returns data from the plugin's static preset data (no API key needed).

**Arguments:**
- `--carrier=<name>` — Filter to a specific carrier
- `--format=table|json`

**JSON output shape:**
```json
{
  "dimension_unit": "in",
  "weight_unit": "lbs",
  "carriers": ["USPS", "FedEx", "UPS", "DHLExpress"],
  "presets": {
    "USPS": [
      {
        "type": "USPS_SmallFlatRateBox",
        "name": "USPS Small Flat Rate Box",
        "carrier": "USPS",
        "length": "8.69",
        "width": "5.44",
        "height": "1.75",
        "weight": "0.2",
        "maxweight": "70"
      }
    ]
  }
}
```

Dimensions are already converted to the store's WooCommerce units. This output is NOT directly pasteable into `settings set boxes` — it is a wrapper object (`{dimension_unit, weight_unit, carriers, presets}`) where `presets` is keyed by carrier, whereas `settings set boxes` expects a flat JSON array of box objects. To use a preset, map its fields into a box-array entry: take `type`, `length`, `width`, `height`, `weight`, `maxweight` as-is, map `name` -> `boxName`, and add `enabled: "yes"`.

---

### `wp <NAMESPACE> boxes types`

List available package type IDs from the carrier adapter's package-type catalog. This is NOT a live API connectivity check: it reads the adapter's catalog and only errors with "Configure API credentials first" when the adapter is not initialized. A successful run confirms credentials are configured and the adapter initialized — for a real connectivity test, use `rates quote`.

**Arguments:** `--format=table|json`

**JSON output shape:**
```json
{
  "types": {
    "parcel": "Parcel",
    "USPS_SmallFlatRateBox": "USPS Small Flat Rate Box",
    "USPS_MediumFlatRateBox1": "USPS Medium Flat Rate Box (Top Loading)"
  }
}
```

---

## Shipping Operation Commands (PRO)

> **License gating.** In the PRO plugin, only these commands are gated behind an ACTIVE license and are NOT registered until the license is activated: `shipments`, `labels`, `track`, `manifest`, `orders`. The `license` and `boxes` commands are ALWAYS registered (so you can activate a license via CLI on a fresh install). `status` is also ALWAYS available — the free plugin registers it unconditionally, and the PRO plugin only overrides it with a PRO-specific version once the license is active. The free-plugin read commands (`status`, `settings`, `rates`, `validate`, `features`, `services`, `zones`, `products`) are never license-gated.

> Many of these are BATCH commands keyed by `--orders=<ids>` (comma-separated WooCommerce order IDs), while per-shipment commands take a positional `<shipment-id>` plus `--order=<id>` (singular). Read each signature carefully.

### `wp <NAMESPACE> orders create --orders=<ids>`

Create carrier orders for one or more WooCommerce orders (BATCH). Requires the `CreateOrder` carrier feature.

**Arguments:**
- `--orders=<ids>` — (Required) One or more WooCommerce order IDs, comma-separated (e.g. `123,456`)
- `--vendor=<id>` — Vendor ID for multi-vendor setups
- `--format=table|json`

**Table columns:** Order ID, Status, Carrier Order ID, Error

### `wp <NAMESPACE> shipments list --order=<id>`

List all shipments for a single order.

**Arguments:**
- `--order=<id>` — (Required) WooCommerce order ID
- `--vendor=<id>` — Vendor ID for multi-vendor setups
- `--format=table|json`

**Table columns:** Shipment ID, Status, Service, Cost, Tracking

### `wp <NAMESPACE> shipments get <shipment-id> --order=<id>`

Get details of a specific shipment. Requires a positional shipment ID and the associated order ID.

**Arguments:**
- `<shipment-id>` — (Required) Shipment identifier
- `--order=<id>` — (Required) WooCommerce order ID
- `--vendor=<id>` — Vendor ID for multi-vendor setups
- `--format=table|json`

**Table columns:** Field, Value (JSON output returns the raw shipment object.)

### `wp <NAMESPACE> shipments create --orders=<ids>`

Create shipments for one or more orders (BATCH). Requires the `CreateShipment` carrier feature.

**Arguments:**
- `--orders=<ids>` — (Required) Comma-separated WooCommerce order IDs
- `--vendor=<id>` — Vendor ID for multi-vendor setups

**Output:** Logs per-order shipment counts and a success summary (no structured JSON).

### `wp <NAMESPACE> shipments fetch <shipment-id> --order=<id>`

Fetch updated shipment data from the carrier for a single shipment. Requires the `GetShipment` carrier feature.

**Arguments:**
- `<shipment-id>` — (Required) Shipment identifier
- `--order=<id>` — (Required) WooCommerce order ID
- `--vendor=<id>` — Vendor ID for multi-vendor setups

### `wp <NAMESPACE> labels purchase --orders=<ids>`

Purchase shipping labels for one or more orders (BATCH). Automatically creates shipments if they do not exist. Requires the `BuyShipment` carrier feature.

**Arguments:**
- `--orders=<ids>` — (Required) Comma-separated WooCommerce order IDs
- `--vendor=<id>` — Vendor ID for multi-vendor setups
- `--service=<id>` — Force a specific carrier service for the label
- `--return` — Purchase a return label (needs a default return service configured)

**Per-buy override flags** (mirror the order metabox toggles; each needs the corresponding carrier feature):
- `--cod` / `--cod-amount=<n>` / `--cod-method=<m>` — cash on delivery
- `--insurance` / `--insurance-amount=<n>` — insurance / declared value
- `--signature` / `--signature-type=<t>` — signature required + type (e.g. `ADULT`)
- `--dry-ice` — dry-ice handling (the dry-ice weight is derived from the parcel weight; there is no separate weight flag)
- `--saturday-delivery`, `--hold-for-pickup`, `--alcohol`
- `--label-format=<fmt>` (PDF/PNG/ZPLII), `--label-size=<size>`

**Output:** Logs per-order label counts and a success summary.

### `wp <NAMESPACE> labels refund <shipment-id> --order=<id>`

Refund a shipping label for a single shipment. Requires the `RefundShipment` carrier feature.

**Arguments:**
- `<shipment-id>` — (Required) Shipment identifier
- `--order=<id>` — (Required) WooCommerce order ID
- `--vendor=<id>` — Vendor ID for multi-vendor setups

### `wp <NAMESPACE> labels download <shipment-id> --order=<id>`

Download a single label PDF. Takes a positional shipment ID plus `--order=<id>`. Saves to a temp file unless `--output` is given. Errors if the output file already exists.

**Arguments:**
- `<shipment-id>` — (Required) Shipment identifier
- `--order=<id>` — (Required) WooCommerce order ID
- `--output=<path>` — File path to save the PDF (defaults to a temp file)
- `--vendor=<id>` — Vendor ID for multi-vendor setups

### `wp <NAMESPACE> labels pdf --orders=<ids> --output=<path>`

Combine labels for multiple orders into a single PDF (BATCH).

**Arguments:**
- `--orders=<ids>` — (Required) Comma-separated WooCommerce order IDs
- `--output=<path>` — (Required) File path to save the combined PDF
- `--vendor=<id>` — Vendor ID for multi-vendor setups

### `wp <NAMESPACE> track <shipment-id> --order=<id>`

Track a shipment and display its tracking overview and events. Requires BOTH a positional shipment ID AND `--order=<id>` — the command resolves the shipment within the given order.

**Arguments:**
- `<shipment-id>` — (Required) Shipment identifier
- `--order=<id>` — (Required) WooCommerce order ID
- `--vendor=<id>` — Vendor ID for multi-vendor setups
- `--format=table|json`

**JSON output shape:**
```json
{
  "overview": {
    "Status": "TRANSIT",
    "Carrier": "usps",
    "Tracking Number": "9400111899560000000000",
    "Service": "USPS Ground Advantage"
  },
  "events": [
    {"Date": "2026-01-15T10:00:00Z", "Status": "Accepted", "Location": "San Francisco, CA, US"}
  ]
}
```

The `events` array is omitted when there is no tracking history. Table mode prints an "Shipment Overview" table (Field, Value) followed by a "Tracking Events" table (Date, Status, Location).

### `wp <NAMESPACE> manifest create --shipments=<ids>`

Create a manifest for the specified shipments. Requires the `CreateManifest` carrier feature. This is NOT an argless "all pending shipments" command — you must list the shipment IDs.

**Arguments:**
- `--shipments=<ids>` — (Required) Comma-separated shipment IDs
- `--ship-date=<YYYY-MM-DD>` — Ship date for the manifest. Defaults to today. Must be a valid `YYYY-MM-DD` date.

**Example:**
```bash
wp <NAMESPACE> manifest create --shipments=abc123,def456 --ship-date=2026-01-15
```

---

## License Commands (PRO)

### `wp <NAMESPACE> license status`

Check license status. Logs `License Status: Active|Inactive` and a redacted `License Key`.

### `wp <NAMESPACE> license activate <key>`

Activate a license key. The key is a POSITIONAL argument, not a `--key=` flag.

**Arguments:**
- `<key>` — (Required) The license key to activate

**Example:**
```bash
wp <NAMESPACE> license activate abc123def456
```

### `wp <NAMESPACE> license deactivate`

Deactivate the current license (clears the stored license key).
