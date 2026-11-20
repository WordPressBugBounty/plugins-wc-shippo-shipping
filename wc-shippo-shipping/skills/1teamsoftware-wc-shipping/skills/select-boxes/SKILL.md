---
name: select-boxes
description: "Analyze product catalog dimensions and order history to recommend optimal box configuration for WooCommerce shipping. Use when: (1) user asks what boxes they need, (2) setting up box configuration, (3) optimizing box coverage, (4) comparing carrier-standard vs custom boxes, (5) predicting box needs for a new store. Works with all carrier plugins (Shippo, EasyPost, FedEx, UPS, ShipEngine, ShipStation, ShipMondo, StallionExpress, Chitchats)."
---

# Box Selection & Configuration

## Arguments: $ARGUMENTS

Analyze product catalog and order history to recommend optimal box configuration. If the user provides a carrier name (e.g., "USPS"), scope recommendations to that carrier.

## Discover the Plugin

```bash
wp plugin list --status=active --format=csv --fields=name,title 2>&1 | grep shipping
```

## Pre-Flight

```bash
wp option get woocommerce_dimension_unit
wp option get woocommerce_weight_unit
```

Check products exist:
```bash
wp <NAMESPACE> products stats --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

If `summary.total_physical` is 0: "No published products found. Add products first."

---

## Phase 1: PRODUCT ANALYSIS

```bash
wp <NAMESPACE> products stats --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Returns: `summary` with aggregate stats, `size_distribution` with category counts/percentages (tiny, small, medium, large, oversized), `top_products_by_volume`.

```
PRODUCT CATALOG ANALYSIS
------------------------
Total physical products: X
With complete data: Y
Dimension range: AxBxC to DxExF <unit>
Weight range: G to H <unit> (avg: I <unit>)

SIZE DISTRIBUTION:
  Tiny (<100 cu in):    N (XX%) -- phones, mice, small accessories
  Small (100-500 cu in): N (XX%) -- headphones, tablets, keyboards
  Medium (500-2000):     N (XX%) -- laptops, shoe boxes, small appliances
  Large (2000-8000):     N (XX%) -- monitors, printers
  Oversized (>8000):     N (XX%) -- furniture, large equipment
```

---

## Phase 2: ORDER ANALYSIS

```bash
wp <NAMESPACE> products orders --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Returns: `order_count`, `item_count_distribution`, `top_destinations`, `domestic_vs_international`, `largest_multi_item_orders`.

If `order_count` is 0, skip and note "No order history -- basing recommendations on product catalog only."

```
ORDER PATTERN ANALYSIS
----------------------
Single-item orders: XX% -- box fits largest single product
2-3 item orders: XX% -- box fits typical combos
4+ item orders: XX% -- need largest box
```

---

## Phase 3: BOX MATCHING

### Get available carrier box presets

```bash
wp <NAMESPACE> boxes presets --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Returns `dimension_unit`, `weight_unit`, `carriers`, and `presets` nested by carrier. Each preset has: `type`, `name`, `carrier`, `length`, `width`, `height`, `weight`, `maxweight`.

### Test each candidate box

For each preset (or custom size), check product coverage:

```bash
wp <NAMESPACE> products fit-box --length=L --width=W --height=H --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Returns: `products_fit`, `coverage_pct`, `unfit_products_sample`.

### Box type strategy

- `type: "parcel"` -- ALL carriers quote on this box. Standard dimensional weight pricing.
- `type: "<carrier-specific ID>"` -- ONLY that carrier quotes. Unlocks special rates (flat rate, packaging pricing).
- **Recommended**: Hybrid -- carrier-specific for flat-rate savings + custom parcels for full coverage.

### Present coverage analysis

```
BOX COVERAGE ANALYSIS
------------------------------------------------------------
Box                    | Type ID              | Fits N/Y (Z%) | Recommendation
------------------------------------------------------------
USPS Small Flat Rate   | USPS_SmallFlatRateBox| 520/1735 (30%)| Keep (flat rate)
USPS Medium Flat Rate  | USPS_MediumFlatRateBox1|1420/1735(82%)| Keep (covers most)
Custom 10x8x6 parcel   | parcel               | 1350/1735(78%)| Keep (multi-carrier)
Custom 24x18x12 parcel | parcel               | 1710/1735(99%)| Keep (catches large)
------------------------------------------------------------

COVERAGE GAPS:
  25 products (1.4%) don't fit ANY box:
    - Largest: Product Name (39x10.6x6 in, 14.9 lbs)
    - Needs custom: 40x12x7 parcel
```

Use actual preset names and type IDs from `boxes presets` output. Do NOT hardcode carrier names or type IDs.

---

## Phase 4: RECOMMEND

### Recommendation rules

1. **Start with custom parcel boxes** (`type: "parcel"`) -- work with ALL carriers
   - Size to cover each size cluster (tiny, small, medium, large)
   - Add 1-2 inches padding to each dimension for packing material
2. **Add carrier-specific boxes** ONLY when they provide pricing advantage (flat rate for heavy items)
3. **Avoid redundant boxes** -- if a custom parcel covers the same range as a carrier box, pick one
4. **Ensure 100% product coverage** -- every product must fit at least one box

### Present recommendation

```
RECOMMENDED BOX CONFIGURATION
------------------------------------------------------------
CARRIER-SPECIFIC BOXES (special rates from this carrier only):
1. <name> | <type> | <dims> | Covers XX% | <reason>

CUSTOM PARCEL BOXES (rates from ALL carriers):
2. Custom Small | parcel | <dims> | Covers XX% | <product types>
3. Custom Large | parcel | <dims> | Covers XX% | <product types>

TOTAL COVERAGE: XX% of products fit at least one box
```

### Sandbox rate limitation

Carrier sandbox/test mode does NOT show flat-rate pricing differences. Rate comparisons in sandbox are unreliable for evaluating flat-rate vs standard pricing. Full pricing differentiation only appears in production/live mode.

---

## Phase 5: APPLY

After user approval:

```bash
wp <NAMESPACE> settings set boxes '[... approved box JSON ...]'
```

### Box JSON format

Each box object requires: `boxName`, `type`, `length`, `width`, `height`. Optional: `enabled` ("yes"), `weight`, `maxweight`.

When using presets from `boxes presets`, map `name` -> `boxName` and add `enabled: "yes"`.

### Verify

```bash
wp <NAMESPACE> settings get boxes 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Test rates with different product sizes:
```bash
wp <NAMESPACE> rates quote --products=<small_id> --destination="<origin address>"
wp <NAMESPACE> rates quote --products=<large_id> --destination="<origin address>"
```

---

## Technical Notes

1. **Dimension rotation** -- The `fit-box` command handles dimension rotation automatically.
2. **Carrier box exclusivity** -- Carrier-specific type IDs (e.g., `USPS_SmallFlatRateBox`) only get rates from that carrier.
3. **Parcel type** -- `type: "parcel"` gets rates from ALL carriers using dimensional weight.
4. **Padding** -- Add 1-2 inches to each product dimension when calculating minimum box size.
5. **Multi-item orders** -- Phase 2 helps size boxes for typical multi-item shipments.
6. **No orders** -- If no completed orders, skip Phase 2. Re-run after orders accumulate.

For carrier-specific box dimensions and type IDs, see [references/carrier-boxes.md](references/carrier-boxes.md).
