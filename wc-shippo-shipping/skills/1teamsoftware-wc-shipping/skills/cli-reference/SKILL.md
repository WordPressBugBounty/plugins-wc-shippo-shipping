---
name: cli-reference
description: "Reference guide for WooCommerce shipping CLI commands across all carrier plugins (Shippo, EasyPost, FedEx, UPS, ShipEngine, ShipStation, ShipMondo, StallionExpress, Chitchats). Use when: (1) user asks about available shipping commands, (2) need to look up a command's arguments or output format, (3) need to understand what a CLI command does, (4) exploring shipping plugin capabilities via CLI."
---

# Shipping CLI Command Reference

## Arguments: $ARGUMENTS

This is the reference manual for WooCommerce shipping CLI commands. All commands use the same interface regardless of carrier plugin.

## Discovering the Active Plugin

Before running any command, identify the active shipping plugin and its namespace:

```bash
wp plugin list --status=active --format=csv --fields=name,title 2>&1 | grep shipping
```

The CLI namespace is the registered top-level `wp` command, which is the carrier's
**base** plugin slug (e.g. `wc-shippo-shipping`). A `-pro` add-on *extends* that
command rather than registering its own, so when both a base and a `-pro` plugin are
active, the namespace is the base (non-`-pro`) slug. Examples:
- `wc-shippo-shipping` (with or without `wc-shippo-shipping-pro` also active) -> `wc-shippo-shipping`
- `wc-easypost-shipping` (+ optional `-pro`) -> `wc-easypost-shipping`
- `wc-fedex-shipping` (+ optional `-pro`) -> `wc-fedex-shipping`

Confirm empirically: run `wp <namespace> status`; if it reports "not a registered
command", try the other active shipping slug. Store the working namespace and
substitute it for `<NAMESPACE>` in all commands below.

## Output Cleanup

CLI output may contain PHP deprecation notices. Filter with:

```bash
2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Use `--format=json` for structured output and pipe through `jq` for parsing.

## Quick Reference

### System

| Command | Description |
|---|---|
| `wp <NAMESPACE> status [--format=table\|json\|csv\|yaml\|count]` | Plugin status as a list of `{field, value}` records: version, carrier, sandbox/debug, origin, instance count, multi-vendor |
| `wp <NAMESPACE> validate [--format=table\|json\|csv\|yaml\|count]` | Run all configuration validators (list of `{validator, status, message}`) |
| `wp <NAMESPACE> features [--format=table\|json\|csv\|yaml\|count]` | List carrier capability flags (list of `{feature, supported}`, yes/no) |
| `wp <NAMESPACE> services [--format=table\|json\|csv\|yaml\|count]` | List carrier service IDs with enabled status (list of `{service_id, name, enabled}`) |
| `wp <NAMESPACE> zones [--format=table\|json\|csv\|yaml\|count]` | List shipping zones (list of zone records with `plugin_active`) |

### Settings

| Command | Description |
|---|---|
| `wp <NAMESPACE> settings list [--instance=<id>]` | List all settings (optionally for a zone instance) |
| `wp <NAMESPACE> settings get <key> [--instance=<id>] [--raw]` | Get a specific setting value |
| `wp <NAMESPACE> settings set <key> <value> [--instance=<id>]` | Set a setting (supports JSON) |
| `wp <NAMESPACE> settings set boxes '[...]'` | Set box configuration (JSON array) |
| `wp <NAMESPACE> settings set services '[...]'` | Set service configuration (JSON object) |
| `wp <NAMESPACE> settings set origin '{...}'` | Set origin address (JSON object) |

### Products

| Command | Description |
|---|---|
| `wp <NAMESPACE> products audit [--detailed] [--limit=<count>] [--format=table\|json]` | Product shipping readiness check (detailed lists capped at 500 by default; `--limit=0` for unlimited) |
| `wp <NAMESPACE> products stats [--format=table\|json]` | Dimension/weight statistics with size distribution |
| `wp <NAMESPACE> products fit-box --length=L --width=W --height=H [--format=table\|json]` | Test how many products fit a box |
| `wp <NAMESPACE> products orders [--format=table\|json]` | Order shipping analysis |

### Rates

| Command | Description |
|---|---|
| `wp <NAMESPACE> rates get --order=<id> [--vendor=<id>] [--format=table\|json\|csv\|yaml\|count]` | List saved/cached rates for an order (list of `{service, cost, days}`) |
| `wp <NAMESPACE> rates quote --products=<ids> --destination="<address>" [--vendor=<id>] [--timeout=<seconds>] [--format=table\|json\|csv\|yaml\|count]` | Get live rate quotes, list of `{service, cost, days}` (`--timeout` default 30) |

### Boxes (PRO)

| Command | Description |
|---|---|
| `wp <NAMESPACE> boxes presets [--carrier=<name>] [--format=table\|json]` | List carrier box presets with dimensions |
| `wp <NAMESPACE> boxes types [--format=table\|json]` | List available package type IDs |

### Shipping Operations (PRO)

| Command | Description |
|---|---|
| `wp <NAMESPACE> orders create --orders=<ids>` | Create carrier orders (batch, comma-separated order IDs) |
| `wp <NAMESPACE> shipments list --order=<id> [--format=table\|json]` | List shipments for an order |
| `wp <NAMESPACE> shipments get <shipment-id> --order=<id> [--format=table\|json]` | Get shipment details |
| `wp <NAMESPACE> shipments create --orders=<ids>` | Create shipments (batch, comma-separated order IDs) |
| `wp <NAMESPACE> shipments fetch <shipment-id> --order=<id>` | Fetch updated shipment data from carrier |
| `wp <NAMESPACE> labels purchase --orders=<ids>` | Purchase labels (batch, comma-separated order IDs) |
| `wp <NAMESPACE> labels refund <shipment-id> --order=<id>` | Refund a label |
| `wp <NAMESPACE> labels download <shipment-id> --order=<id> [--output=<path>]` | Download a single label PDF |
| `wp <NAMESPACE> labels pdf --orders=<ids> --output=<path>` | Combine labels into one PDF (batch) |
| `wp <NAMESPACE> track <shipment-id> --order=<id> [--format=table\|json]` | Track a shipment (needs shipment ID AND order ID) |
| `wp <NAMESPACE> manifest create --shipments=<ids> [--ship-date=YYYY-MM-DD]` | Create manifest for specified shipments |

### License (PRO)

| Command | Description |
|---|---|
| `wp <NAMESPACE> license status` | Check license status |
| `wp <NAMESPACE> license activate <key>` | Activate license (key is a positional argument) |
| `wp <NAMESPACE> license deactivate` | Deactivate license |

## Common Patterns

### Product ID format for rates quote
```bash
# Single product, qty 1
wp <NAMESPACE> rates quote --products=9405 --destination="123 Main St, New York, NY 10005, US"

# Single product, qty 3
wp <NAMESPACE> rates quote --products=9405:3 --destination="123 Main St, New York, NY 10005, US"

# Multiple products with quantities
wp <NAMESPACE> rates quote --products=9405:2,9406:1 --destination="123 Main St, New York, NY 10005, US"
```

### Address format
Must be a full street address: `"Street, City, State ZIP, Country"`. Just a ZIP code will not return rates from most carriers.

### Settings JSON format
- **Boxes**: JSON array with objects containing `enabled`, `boxName`, `type`, `length`, `width`, `height`, `weight`, optionally `maxweight`
- **Services**: Keyed JSON object `{"service_id": {"enabled": true, "name": "Display Name"}}`
- **Origin**: JSON object with `name`, `address`, `city`, `state`, `postcode`, `country`, `phone`, `email`

### Per-zone instance configuration
When `shippingZones=yes`, each zone method instance can have different settings:

```bash
# Global settings (fallback)
wp <NAMESPACE> settings set boxes '[...]'

# Per-instance overrides
wp <NAMESPACE> settings set boxes '[...]' --instance=3
wp <NAMESPACE> settings set services '{...}' --instance=4
```

### PRO command availability
Commands marked PRO require an active license. Check with:
```bash
wp <NAMESPACE> license status
```

Without a license, base commands (settings, products, rates, validate, status, zones, features, services) still work.

## Detailed Reference

For full command details including all arguments, output columns, JSON shapes, and example invocations, see [references/commands.md](references/commands.md).

## Supported Carrier Plugins

All commands work identically across these plugins:
- Chitchats: `wp wc-chitchats-shipping-pro`
- EasyPost: `wp wc-easypost-shipping-pro`
- FedEx: `wp wc-fedex-shipping-pro`
- ShipEngine: `wp wc-shipengine-shipping-pro`
- ShipMondo: `wp wc-shipmondo-shipping-pro`
- Shippo: `wp wc-shippo-shipping-pro`
- ShipStation: `wp wc-shipstation-shipping-pro`
- StallionExpress: `wp wc-stallionexpress-shipping-pro`
- UPS: `wp wc-ups-shipping-pro`
