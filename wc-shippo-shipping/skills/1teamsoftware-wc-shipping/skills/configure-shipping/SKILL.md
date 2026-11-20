---
name: configure-shipping
description: "Configure WooCommerce shipping plugin settings including origin address, carrier services, shipping zones, and carrier-specific options. Use when: (1) setting up a new shipping plugin, (2) configuring origin address, (3) enabling carrier services, (4) setting up shipping zones, (5) changing shipping settings. Works with all carrier plugins (Shippo, EasyPost, FedEx, UPS, ShipEngine, ShipStation, ShipMondo, StallionExpress, Chitchats)."
---

# Shipping Plugin Configuration

## Arguments: $ARGUMENTS

Configure a WooCommerce shipping plugin: origin address, API credentials, boxes, services, and shipping zones. If `$ARGUMENTS` contains a namespace, use it.

## Discover the Plugin

```bash
wp plugin list --status=active --format=csv --fields=name,title 2>&1 | grep shipping
```

The CLI namespace matches the plugin slug. Store it for all subsequent commands.

## Version Gate

Before configuring anything, confirm the installed plugin is current.

1. Read the installed version:

```bash
wp <NAMESPACE> status --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

`status` returns a list of `{field, value}` records (version, carrier, sandbox/debug, origin, instance count). Find the record whose `field` is `version` and read its `value`.

2. Map the namespace to its row in the current-known-version table maintained in [`setup-shipping/SKILL.md` (Version Table)](../setup-shipping/SKILL.md#version-table) and read `KNOWN_LATEST_VERSION`.

3. Semver-compare installed vs. known. If the installed version is older, present a non-blocking notice:

> "Installed Shippo plugin is **2.4.8**; the current release is **2.4.10**. Updating is recommended before configuring. Download the latest from https://1teamsoftware.com/my-account/downloads/ — want to proceed anyway?"

4. On "no," stop and let the user update. On "yes," continue. The gate never hard-blocks.

### Caveat — bundled-skill staleness

The version table ships bundled inside the plugin, so a customer running an old plugin also runs an old skill with an old table. The gate therefore only fires when **the skill is newer than the installed plugin** — the realistic support scenario (a fresh skill / support agent pointed at a customer's older site). It will always match inside a self-contained install, which is harmless.

## Check Current State

```bash
wp <NAMESPACE> settings list 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
wp <NAMESPACE> validate 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Review what's already configured and what needs attention.

---

## Step 1: ORIGIN ADDRESS

Set the ship-from address:

```bash
wp <NAMESPACE> settings set origin '{"name":"Company Name","address":"123 Main St","city":"San Francisco","state":"CA","postcode":"94105","country":"US","phone":"+1 555 123 4567","email":"ship@example.com"}'
```

Required fields: `address`, `city`, `country`, `postcode`. Optional: `state`, `name`, `phone`, `email`. (`state` is recommended for US/CA destinations but is not enforced by validation.)

Verify:
```bash
wp <NAMESPACE> settings get origin 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

---

## Step 2: API CREDENTIALS

Set the appropriate API token:

```bash
# For sandbox/test mode
wp <NAMESPACE> settings set testApiToken "<your_test_token>"

# For production/live mode
wp <NAMESPACE> settings set liveApiToken "<your_live_token>"
```

Control which token is active:
```bash
wp <NAMESPACE> settings set sandbox yes   # Uses testApiToken
wp <NAMESPACE> settings set sandbox no    # Uses liveApiToken
```

**Always set liveApiToken BEFORE switching sandbox=no.** Switching without a live key means no API token is active and rates will fail.

Verify API connectivity. There is NO dedicated API-connectivity field in `status` — confirm reachability by running an actual API call and treating success as "connected":
```bash
# A successful rate quote proves the API token works.
wp <NAMESPACE> rates quote --products=<id> --destination="123 Main St, New York, NY 10005, US" --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

If rates come back, the API is connected. `wp <NAMESPACE> status` shows version, carrier, sandbox/debug, origin, and instance count — but not connectivity.

---

## Step 3: BOXES

Configure box sizes for rate calculation.

### Quick setup with custom parcels

```bash
wp <NAMESPACE> settings set boxes '[
  {"enabled":"yes","boxName":"Small Box","type":"parcel","length":"8","width":"6","height":"4","weight":"0.5","maxweight":"20"},
  {"enabled":"yes","boxName":"Medium Box","type":"parcel","length":"14","width":"10","height":"8","weight":"1","maxweight":"40"},
  {"enabled":"yes","boxName":"Large Box","type":"parcel","length":"24","width":"18","height":"12","weight":"2","maxweight":"70"}
]'
```

### Using carrier-standard boxes

Query available presets first:
```bash
wp <NAMESPACE> boxes presets --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Then use preset data. Map `name` -> `boxName`, add `enabled: "yes"`:
```bash
wp <NAMESPACE> settings set boxes '[
  {"enabled":"yes","boxName":"USPS Small Flat Rate Box","type":"USPS_SmallFlatRateBox","length":"8.69","width":"5.44","height":"1.75","weight":"0.2","maxweight":"70"},
  {"enabled":"yes","boxName":"Custom Medium","type":"parcel","length":"14","width":"10","height":"8","weight":"1","maxweight":"40"}
]'
```

**Box type strategy:**
- `type: "parcel"` -- ALL carriers quote. Standard dimensional weight pricing.
- `type: "<carrier-specific ID>"` -- Only that carrier quotes. Unlocks special rates.

For detailed box selection, use the `select-boxes` skill.

---

## Step 4: SERVICES

Enable carrier services for rate calculation.

### Discover available services

Use the `services` command — it returns the carrier's service IDs with their enabled status. (`features` returns capability flags, NOT service IDs.)

```bash
wp <NAMESPACE> services --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Output is a list of `{service_id, name, enabled}` records (`enabled` is the string `"yes"`/`"no"`), e.g. `[{"service_id": "usps_ground_advantage", "name": "USPS Ground Advantage", "enabled": "no"}]`. Iterate the records and read `service_id` to get the valid IDs (e.g. `jq -r '.[].service_id'`).

### Set services

Services use a keyed JSON object (NOT an array):

```bash
wp <NAMESPACE> settings set services '{
  "usps_ground_advantage": {"enabled": true, "name": "USPS Ground Advantage"},
  "usps_priority": {"enabled": true, "name": "USPS Priority"},
  "usps_priority_express": {"enabled": true, "name": "USPS Priority Express"}
}'
```

**Important:** Service IDs are carrier-specific. Use `wp <NAMESPACE> services` to discover valid IDs (not `features`, which only reports capability booleans).

**International services** have different IDs from domestic (e.g., `usps_priority_international` vs `usps_priority`). Enable both if shipping internationally.

---

## Step 5: SHIPPING ZONES

Decide between **global-only** (one set of boxes/services everywhere) and **per-zone** (each zone gets its own overrides) based on the merchant's actual needs. Do **not** unconditionally run `settings set shippingZones yes` — make the decision explicit and confirm it with the merchant.

### Decide: is per-zone configuration warranted?

Per-zone is warranted only when the store **diverges** by region, meaning EITHER:

- the store ships internationally (international services differ from domestic and may need different markup), OR
- the merchant wants per-region customization (different markup, services, or boxes per region).

If neither applies, prefer **global-only**: one set of boxes/services everywhere, with `shippingZones` left off.

### If per-zone is warranted — suggest, explain, confirm

Ask the merchant:

> "You ship internationally [or: want per-region pricing]. International services differ from domestic and you may want a different markup overseas. I can enable per-zone configuration so each zone gets its own boxes/services. Want me to?"

Only on **yes**, enable per-zone configuration:

```bash
wp <NAMESPACE> settings set shippingZones yes
```

List zones, add the method to the needed zones, and apply per-instance overrides where divergence is wanted:

```bash
wp wc shipping_zone list --fields=id,name --format=table --user=1
wp wc shipping_zone_method create --zone_id=ZONE_ID --method_id=<NAMESPACE> --user=1
```

Per-instance overrides — the way to customize each zone once per-zone is enabled:

```bash
# Global (fallback for instances without overrides)
wp <NAMESPACE> settings set boxes '[...]'

# Per-instance (overrides global for that zone method instance only)
wp <NAMESPACE> settings set boxes '[...]' --instance=3
wp <NAMESPACE> settings set services '{...}' --instance=4
```

### If global-only — add minimal zone coverage, leave `shippingZones` off

WooCommerce requires the method in at least one zone for rates to appear at checkout, so "global-only" still means adding the method to the minimal set of zones required for checkout coverage:

```bash
wp wc shipping_zone list --fields=id,name --format=table --user=1
# Domestic zone — always
wp wc shipping_zone_method create --zone_id=<domestic_zone_id> --method_id=<NAMESPACE> --user=1
# Rest of World — only if the store ships internationally
wp wc shipping_zone_method create --zone_id=<rest_of_world_id> --method_id=<NAMESPACE> --user=1
```

Do NOT run `settings set shippingZones yes`. One set of global boxes/services applies to every zone.

### Verify zone coverage

```bash
wp <NAMESPACE> zones 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

If the plugin is NOT in any zone, no rates will appear at checkout. The `zones` command output reliably shows `plugin_active`, `instance_id`, and `method_id` for each zone so you can see where the method is (or isn't) installed; it may also surface a warning, but do not rely on it printing an exact fix command.

### Common zone configurations

- **Single zone (global-only)**: One method in Zone 0 (Rest of World) -> all destinations same rates; `shippingZones` left off
- **Domestic + International (global-only)**: Method in Zone 1 (domestic) + Zone 0 (Rest of World); `shippingZones` left off if rates/services are the same everywhere
- **Per-region pricing (per-zone enabled)**: `shippingZones yes`, then per-instance overrides per zone for different markup/services/boxes

---

## Step 6: VERIFY

Run all checks after configuration:

```bash
# Validate all settings
wp <NAMESPACE> validate 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'

# Check status
wp <NAMESPACE> status 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'

# Test rates with a real product
wp <NAMESPACE> rates quote --products=<id> --destination="<origin address>" 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

All validators should show PASS. If not, address each FAIL/WARN item.

---

## Common Settings Reference

| Key | Values | Description |
|---|---|---|
| `enableLiveShippingRates` | `yes`\|`no` | Enable live rate calculation |
| `sandbox` | `yes`\|`no` | Test mode (testApiToken) vs live mode (liveApiToken) |
| `debug` | `yes`\|`no` | Log rate requests/responses. Disable in production. |
| `priceAdjustment` | number | Fixed amount added to every quoted rate (negative to discount) |
| `priceAdjustmentPercent` | number | Multiplier applied to every quoted rate (e.g., `1.10` = +10%) |
| `shippingZones` | `yes`\|`no` | Enable per-zone configuration |

## Sandbox to Live Transition Checklist

1. Verify everything works in sandbox (rates, boxes, services)
2. Set the live API key: `settings set liveApiToken "key"`
3. Verify the live key: `settings get liveApiToken --raw`
4. Switch to live: `settings set sandbox no`
5. Test rates immediately: `rates quote --products=<id> --destination="..."`
6. Disable debug: `settings set debug no`

## Error Recovery

- **"Setting is locked by static configuration (wp-config.php)"** -- Site admin has locked critical settings. Update wp-config.php directly.
- **"No rates returned"** -- Check API token, origin address, product weight/dimensions, zone coverage.
- **"No rates at checkout but CLI rates work"** -- Plugin not in the shipping zone matching the customer's address. Run `wp <NAMESPACE> zones` for the fix command.
- **"Invalid boxes format"** -- Each box needs `boxName`, `type`, `length`, `width`, `height` fields (`enabled` and `weight` are optional).
