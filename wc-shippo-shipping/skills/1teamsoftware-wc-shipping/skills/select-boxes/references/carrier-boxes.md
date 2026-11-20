# Carrier Standard Box Reference

## Table of Contents

1. [USPS Boxes](#usps-boxes)
2. [FedEx Boxes](#fedex-boxes)
3. [UPS Boxes](#ups-boxes)
4. [DHL Express Boxes](#dhl-express-boxes)
5. [Using Box Presets Dynamically](#using-box-presets-dynamically)

---

## USPS Boxes

### Flat Rate Boxes

| Box Name | Type ID | L x W x H (in) | Max Weight |
|---|---|---|---|
| USPS Flat Rate Envelope | `USPS_FlatRateEnvelope` | 12.5 x 9.5 x 0.75 | 70 lbs |
| USPS Flat Rate Padded Envelope | `USPS_FlatRatePaddedEnvelope` | 12.5 x 9.5 x 1 | 70 lbs |
| USPS Small Flat Rate Box | `USPS_SmallFlatRateBox` | 8.69 x 5.44 x 1.75 | 70 lbs |
| USPS Medium Flat Rate Box (Top Loading) | `USPS_MediumFlatRateBox1` | 11.25 x 8.75 x 6 | 70 lbs |
| USPS Medium Flat Rate Box (Side Loading) | `USPS_MediumFlatRateBox2` | 14 x 12 x 3.5 | 70 lbs |
| USPS Large Flat Rate Box | `USPS_LargeFlatRateBox` | 17.88 x 14.38 x 7 | 70 lbs |
| USPS Large Flat Rate Board Game Box | `USPS_LargeFlatRateBoardGameBox` | 23.69 x 11.75 x 3 | 70 lbs |

### Regional Rate Boxes

| Box Name | Type ID | L x W x H (in) | Max Weight |
|---|---|---|---|
| USPS Regional Rate Box A (Top) | `USPS_RegionalRateBoxA1` | 10.13 x 7.13 x 5 | 15 lbs |
| USPS Regional Rate Box A (Side) | `USPS_RegionalRateBoxA2` | 13.06 x 11.06 x 2.38 | 15 lbs |
| USPS Regional Rate Box B (Top) | `USPS_RegionalRateBoxB1` | 14.13 x 10.63 x 6 | 20 lbs |
| USPS Regional Rate Box B (Side) | `USPS_RegionalRateBoxB2` | 16.25 x 14.5 x 2.38 | 20 lbs |

**Note:** Flat rate boxes have fixed shipping cost regardless of weight (up to max). Regional rate boxes have zone-based pricing. Both are USPS-only type IDs.

---

## FedEx Boxes

| Box Name | Type ID | L x W x H (in) | Max Weight |
|---|---|---|---|
| FedEx Small Box (S1) | `FedEx_Box_Small_1` | 12.38 x 10.88 x 1.75 | 20 lbs |
| FedEx Medium Box (M1) | `FedEx_Box_Medium_1` | 13.25 x 11.5 x 2.38 | 20 lbs |
| FedEx Large Box (L1) | `FedEx_Box_Large_1` | 17.5 x 12.38 x 3 | 28.6 lbs |
| FedEx Extra Large Box (X1) | `FedEx_Box_Extra_Large_1` | 24 x 18 x 18 | 150 lbs |
| FedEx Tube | `FedEx_Tube` | 38 x 6 x 6 | 20 lbs |
| FedEx Small Pak | `FedEx_Pak_2` | 12.75 x 10.25 x 1 | 50 lbs |
| FedEx Large Pak | `FedEx_Pak_1` | 15.5 x 12.75 x 1 | 50 lbs |
| FedEx Padded Pak | `FedEx_Padded_Pak` | 14.75 x 11.75 x 1 | 50 lbs |
| FedEx Extra Large Pak | `FedEx_XL_Pak` | 20.75 x 17.5 x 1.5 | 50 lbs |

**Note:** FedEx box type IDs are FedEx-specific. Only FedEx returns rates for these. Use `type: "parcel"` for multi-carrier coverage at similar sizes.

---

## UPS Boxes

| Box Name | Type ID | L x W x H (in) | Max Weight |
|---|---|---|---|
| UPS Express Box Small | `UPS_Express_Box_Small` | 13.19 x 11.25 x 2.19 | 30 lbs |
| UPS Express Box Medium | `UPS_Express_Box_Medium` | 16.13 x 13.19 x 2.75 | 30 lbs |
| UPS Express Box Large | `UPS_Express_Box_Large` | 18.06 x 14.94 x 3.56 | 30 lbs |
| UPS Express Tube | `UPS_Express_Tube` | 38.25 x 6 x 6.75 | 30 lbs |
| UPS Express Pak | `UPS_Express_Pak` | 16.5 x 13.19 x 1.5 | 10 lbs |

**Note:** UPS box type IDs are UPS-specific. Only UPS returns rates for these.

---

## DHL Express Boxes

| Box Name | Type ID | L x W x H (in) | Max Weight |
|---|---|---|---|
| DHL Express Envelope | `DHL_Express_Envelope` | 13.78 x 9.45 x 0.59 | 0.66 lbs |
| DHL Flyer (Small) | `DHL_Flyer_Small` | 10.24 x 8.27 x 0.79 | 4.4 lbs |
| DHL Flyer (Large) | `DHL_Flyer_Large` | 16.93 x 13.39 x 1.18 | 6.6 lbs |
| DHL Box 2 | `DHL_Box_2` | 13.39 x 12.6 x 3.15 | 22 lbs |
| DHL Box 3 | `DHL_Box_3` | 17.32 x 12.6 x 3.15 | 44 lbs |
| DHL Box 4 | `DHL_Box_4` | 17.32 x 12.6 x 7.87 | 66 lbs |
| DHL Box 5 | `DHL_Box_5` | 19.69 x 15.75 x 7.87 | 70 lbs |
| DHL Box 6 | `DHL_Box_6` | 19.69 x 15.75 x 11.81 | 70 lbs |
| DHL Box 8 | `DHL_Box_8` | 23.62 x 19.69 x 11.81 | 70 lbs |

**Note:** DHL presets use the generic `parcel` package type under the hood (the `DHL_*` preset IDs are the preset keys, while their submitted `type` is `parcel`). DHL box availability varies by origin country. Use `boxes presets` to see what's available for your specific carrier configuration.

---

## Using Box Presets Dynamically

Rather than relying on this static reference, query the plugin for current presets:

```bash
wp <NAMESPACE> boxes presets --format=json 2>&1 | grep -vE 'Deprecated|null as|Undefined|^$|textdomain'
```

This returns all available presets with dimensions already in the store's units. Dimensions and type IDs may vary by:
- Carrier plugin version
- Carrier API updates
- Custom presets added via the `wc_shipping_box_presets` filter

The `boxes presets` command is the authoritative source. Use this reference only when the CLI is unavailable (e.g., planning without site access).

### Mapping presets to settings

When configuring boxes from presets, transform the field names:

| `boxes presets` field | `settings set boxes` field |
|---|---|
| `name` | `boxName` |
| `type` | `type` |
| `length` | `length` |
| `width` | `width` |
| `height` | `height` |
| `weight` | `weight` |
| `maxweight` | `maxweight` |
| *(not in presets)* | `enabled` (set to `"yes"`) |

### Filtering by carrier

```bash
wp <NAMESPACE> boxes presets --carrier=USPS --format=json
```

Returns only presets for the specified carrier.
