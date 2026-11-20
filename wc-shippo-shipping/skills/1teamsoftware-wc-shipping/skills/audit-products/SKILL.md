---
name: audit-products
description: "Audit WooCommerce products for missing or incorrect weight/dimension data needed for shipping rate calculation. Use when: (1) products are missing weight or dimensions, (2) user wants to check product shipping readiness, (3) shipping rates fail due to missing product data, (4) need to research and fix product specs. Works with all carrier plugins (Shippo, EasyPost, FedEx, UPS, ShipEngine, ShipStation, ShipMondo, StallionExpress, Chitchats)."
---

# Product Shipping Audit & Fix

## Arguments: $ARGUMENTS

Audit WooCommerce products for missing or incorrect weight/dimension data. If the user provides specific product IDs or categories, scope the audit to those. Otherwise, audit all physical products.

## Discover the Plugin

```bash
wp plugin list --status=active --format=csv --fields=name,title 2>&1 | grep shipping
```

Store the namespace for all subsequent commands.

## Pre-Flight: Check Store Units

```bash
wp option get woocommerce_weight_unit
wp option get woocommerce_dimension_unit
```

All research results must be converted to match these units before display and before applying fixes.

---

## Phase 1: SCAN

```bash
wp <NAMESPACE> products audit --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

For the full product lists (products missing weight, missing dimensions, or with suspicious data):

```bash
wp <NAMESPACE> products audit --detailed --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

The `--detailed` flag adds `missing_weight_products`, `missing_dimensions_products`, and `suspicious_data_products` arrays with `id`, `name`, `sku`, `post_type`, and current values (each product appears once).

> The detailed lists are capped at 500 products by default. On large catalogs the arrays are silently truncated — pass `--limit=<count>` to raise the cap, or `--limit=0` for unlimited:
> ```bash
> wp <NAMESPACE> products audit --detailed --limit=0 --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
> ```

### Present the summary

```
PRODUCT SHIPPING AUDIT
----------------------
Total physical products: X
Complete (weight + dims): Y (Z%)
Missing weight: N products
Missing dimensions: M products
Missing both: K products
Suspicious data: S products (list with reasons)
```

If more than 50 products need attention, ask the user if they want to process in batches or focus on a subset.

---

## Phase 2: RESEARCH

For each product flagged in Phase 1 (process in batches of 20-50):

1. **Search the web** for product specifications using the product name and SKU
2. **Extract** weight, length, width, height from results
3. **Convert** to match the store's WooCommerce units
4. **Assign confidence:**
   - **High** -- Manufacturer website, official spec sheet
   - **Medium** -- Amazon listing, major retailer, multiple consistent sources
   - **Low** -- Forum post, single unknown retailer, estimated from similar products

### Unit conversion reference
- Weight: 1 kg = 2.20462 lbs, 1 lb = 16 oz, 1 oz = 28.3495 g
- Dimensions: 1 inch = 2.54 cm, 1 foot = 30.48 cm

### Present research results

**For products with MISSING data:**
```
ID   | Name          | SKU     | Found Weight    | Found Dims (LxWxH) | Source        | Confidence
9405 | Blue Widget   | BW-100  | 0.5 lbs         | 8x6x4 in            | manufacturer  | High
```

**For products with WRONG data** (show OLD -> NEW):
```
ID   | Name          | Current              -> Researched          | Source       | Confidence
17755| MacBook Pro   | 50 lbs, 40x30x20"    -> 4.7 lbs, 14x10x0.6" | apple.com    | High
```

If no results are found for a product, mark as "not found". Do NOT fabricate or estimate values.

---

## Phase 3: CONFIRM

Present the research table and ask the user which products to update:
- "Which products should I update? You can say 'all', 'high confidence only', 'high and medium', or list specific IDs."
- Group by confidence level (High first, then Medium, then Low)
- For Low confidence items, recommend manual verification

Wait for user approval before proceeding.

---

## Phase 4: FIX

For each approved product:

### Simple products
```bash
wp wc product update <id> --weight='<value>' --user=1
wp wc product update <id> --dimensions='{"length":"<L>","width":"<W>","height":"<H>"}' --user=1
```

### Variable products
Update the parent AND all variations:
```bash
# Update parent
wp wc product update <parent_id> --weight='<value>' --user=1
wp wc product update <parent_id> --dimensions='{"length":"<L>","width":"<W>","height":"<H>"}' --user=1

# Find variations
VARIATIONS=$(wp wc product list --parent=<parent_id> --fields=id --format=ids --user=1)

# Update each variation
for variation_id in $VARIATIONS; do
  wp wc product update <variation_id> --weight='<value>' --user=1
  wp wc product update <variation_id> --dimensions='{"length":"<L>","width":"<W>","height":"<H>"}' --user=1
done
```

---

## Phase 5: VERIFY

Re-run the audit to confirm fixes:

```bash
wp <NAMESPACE> products audit --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

Present the final report:
```
SHIPPING AUDIT COMPLETE
-----------------------
Fixes Applied: X products updated
  - Weight fixed: N products
  - Dimensions fixed: M products
  - Variations updated: V variations across P parent products

Still needs attention: Y products
  - Could not find specs: A products (list IDs and names)
  - Low confidence (skipped): B products (list IDs and names)
```

---

## Technical Notes

1. **Unit conversion** -- Convert all research to match `woocommerce_weight_unit` and `woocommerce_dimension_unit` before display and before applying.
2. **Variable products** -- Always fix both parent AND all variations. Use `wp wc product list --parent=<id> --fields=id --format=ids --user=1` to find variations.
3. **Virtual/downloadable exclusion** -- The `products audit` command automatically excludes virtual and downloadable products.
4. **Batch processing** -- Process products in batches of 20-50. Do not research hundreds at once.
5. **No fabrication** -- Never invent or estimate product specs. Mark as "not found" and let the user decide.
6. **WP-CLI output cleanup** -- Always filter with `2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'`.
