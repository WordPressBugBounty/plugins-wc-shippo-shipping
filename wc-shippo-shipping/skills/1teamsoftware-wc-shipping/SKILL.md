---
name: 1teamsoftware-wc-shipping
description: "Configure, test, and operate 1TeamSoftware WooCommerce multi-carrier shipping plugins via WP-CLI. Use this skill when setting up or troubleshooting live shipping rates, address validation, shipping labels, or tracking for Shippo, EasyPost, FedEx, UPS, ShipStation, ShipEngine, Shipmondo, ChitChats, or Stallion Express. This is the top-level orchestrator: it routes to bundled subskills for setup, product audits, box selection, rate tuning, verification, and troubleshooting. Use when the user mentions WooCommerce shipping rates, a shipping carrier plugin, `wp wc-<carrier>-shipping` commands, or needs accurate cart/checkout shipping rates and labels."
---

# 1TeamSoftware WooCommerce Shipping Plugins

## About These Plugins

1TeamSoftware builds a family of WooCommerce multi-carrier shipping plugins. Each one connects WooCommerce to a different shipping carrier API, but they all share the same engine, the same settings, the same developer hooks, and the same WP-CLI commands. Learn one, and you know them all.

What they do:

- Show live, real-time shipping rates at the cart and checkout
- Validate the customer's shipping address before an order is placed
- Pack items into boxes by dimension and weight to quote accurate rates
- Create shipments and buy shipping labels (single or bulk), with return labels
- Track shipments and email customers as parcels move
- Work with multi-vendor marketplaces (Dokan, WCFM, and others)

## How to Use This Skill (Orchestrator)

This skill is the entry point. Read this file to get your bearings — the carrier namespace, what's free vs PRO, and the command surface — then hand off to the subskill that matches the task. The subskills live in [`skills/`](skills/) and each one is a focused, step-by-step playbook.

| When the goal is to… | Use this subskill | Edition |
|----------------------|-------------------|---------|
| Set up shipping (Free + PRO) | [`setup-shipping`](skills/setup-shipping/SKILL.md) | Free + PRO |
| Set origin, API keys, services, and zones | [`configure-shipping`](skills/configure-shipping/SKILL.md) | Free |
| Find products missing weight or dimensions | [`audit-products`](skills/audit-products/SKILL.md) | Free |
| Choose a box set from the catalog | [`select-boxes`](skills/select-boxes/SKILL.md) | Free |
| Model how real orders pack into boxes | [`predict-boxes`](skills/predict-boxes/SKILL.md) | PRO |
| Tune price adjustments and which services show | [`optimize-rates`](skills/optimize-rates/SKILL.md) | PRO |
| Confirm the setup works / "no rates at checkout" | [`verify-shipping`](skills/verify-shipping/SKILL.md) | Free |
| Diagnose rate, label, or connection failures | [`troubleshoot-shipping`](skills/troubleshoot-shipping/SKILL.md) | PRO |
| Look up a command's arguments or output shape | [`cli-reference`](skills/cli-reference/SKILL.md) | Free |

`setup-shipping` is itself an orchestrator: it chains the audit, box-selection, configuration, and verification subskills into one full setup, and it serves both Free and PRO (labels and tracking phases run only when PRO is active and the merchant wants them). Start there when the user just says "set up my shipping."

## Supported Plugins

| Plugin | Carrier | Product Page | Free Version |
|--------|---------|--------------|--------------|
| Shippo Shipping | Shippo (50+ carriers) | [Product](https://1teamsoftware.com/product/wc-shippo-shipping-pro/) | [WordPress.org](https://wordpress.org/plugins/wc-shippo-shipping/) |
| EasyPost Shipping | EasyPost | [Product](https://1teamsoftware.com/product/wc-easypost-shipping-pro/) | [WordPress.org](https://wordpress.org/plugins/wc-easypost-shipping/) |
| FedEx Shipping | FedEx | [Product](https://1teamsoftware.com/product/wc-fedex-shipping-pro/) | — |
| UPS Shipping | UPS | [Product](https://1teamsoftware.com/product/wc-ups-shipping-pro/) | — |
| ShipStation Shipping | ShipStation | [Product](https://1teamsoftware.com/product/wc-shipstation-shipping-pro/) | [WordPress.org](https://wordpress.org/plugins/wc-shipstation-shipping/) |
| ShipEngine Shipping | ShipEngine | [Product](https://1teamsoftware.com/product/wc-shipengine-shipping-pro/) | [WordPress.org](https://wordpress.org/plugins/wc-shipengine-shipping/) |
| Shipmondo Shipping | Shipmondo | [Product](https://1teamsoftware.com/product/wc-shipmondo-shipping-pro/) | [WordPress.org](https://wordpress.org/plugins/wc-shipmondo-shipping/) |
| ChitChats Shipping | Chit Chats | [Product](https://1teamsoftware.com/product/wc-chitchats-shipping-pro/) | — |
| Stallion Express Shipping | Stallion Express | [Product](https://1teamsoftware.com/product/wc-stallionexpress-shipping-pro/) | — |

## The Command Namespace

This is the one thing that changes between plugins. Each plugin registers its CLI commands under a namespace equal to the plugin slug with the `-pro` suffix removed. The free and PRO versions of a plugin share the same namespace.

| Plugin | Namespace |
|--------|-----------|
| Shippo | `wc-shippo-shipping` |
| EasyPost | `wc-easypost-shipping` |
| FedEx | `wc-fedex-shipping` |
| UPS | `wc-ups-shipping` |
| ShipStation (API v1) | `wc-shipstation-shipping` |
| ShipStation (API v2) | `wc-shipstation-shipping-v2` |
| ShipEngine | `wc-shipengine-shipping` |
| Shipmondo | `wc-shipmondo-shipping` |
| ChitChats | `wc-chitchats-shipping` |
| Stallion Express | `wc-stallionexpress-shipping` |

The current ShipStation plugin is API v2, so its namespace is `wc-shipstation-shipping-v2`. The legacy v1 plugin uses `wc-shipstation-shipping` — confirm which one you have with `wp help | grep shipping`.

To find the namespace on a site, run `wp help | grep shipping` or `wp cli cmd-dump --format=json | grep -o 'wc-[a-z-]*shipping'`.

Throughout these skills, `<NAMESPACE>` stands for whichever namespace applies. Examples use Shippo (`wc-shippo-shipping`).

## Availability: Free vs PRO

- **Free** (where listed on WordPress.org): live rates, address validation, settings, product audits, and the diagnostic CLI commands — `status`, `validate`, `features`, `services`, `zones`, `settings`, `products`, `rates`.
- **PRO** (requires an activated license): everything above plus shipping labels, shipments, tracking, manifests, box presets, and the matching CLI commands — `boxes`, `orders`, `shipments`, `labels`, `track`, `manifest`, `license`.

## Installation

If the plugin isn't on the site yet:

```bash
# Free version from WordPress.org (where available), e.g. Shippo:
wp plugin install wc-shippo-shipping --activate

# PRO: download from the product page, then install the zip:
wp plugin install /path/to/wc-shippo-shipping-pro.zip --activate
```

## CLI Command Overview

All commands follow the form `wp <NAMESPACE> <command> [<subcommand>] [--flags]` and accept `--format=table|json|csv|yaml|count`.

| Command | What it does | Edition |
|---------|--------------|---------|
| `status` | Version, carrier, sandbox/debug/cache flags, origin, live-rate state | Free |
| `validate` | Run all config checks; exits non-zero on failure | Free |
| `features` | Carrier capability flags (rates, labels, insurance, etc.) | Free |
| `services` | Carrier service IDs and which are enabled | Free |
| `zones` | Which WooCommerce shipping zones the plugin is active on | Free |
| `settings list/get/set` | View and change plugin settings (keys redacted) | Free |
| `products audit/stats/fit-box/orders` | Catalog weight/dimension readiness and order analysis | Free |
| `rates quote` | Live rate quote from the carrier API | Free |
| `rates get` | Saved/cached rates for an order | Free |
| `boxes presets/types` | Carrier box presets and package type IDs | PRO |
| `orders create` | Create carrier orders for WooCommerce orders (batch) | PRO |
| `shipments list/get/create/fetch` | Manage shipments for an order | PRO |
| `labels purchase/refund/download/pdf` | Buy, refund, and export shipping labels | PRO |
| `track` | Tracking overview and event history | PRO |
| `manifest create` | Create an end-of-day manifest for shipments | PRO |
| `license status/activate/deactivate` | Manage the PRO license key | PRO |

For every command with its arguments, JSON output shapes, and examples, use the [`cli-reference`](skills/cli-reference/SKILL.md) subskill.

## Notes for Reliable Automation

- Some commands print a log line or `Warning:` on stderr before JSON. Read stdout only: `... --format=json 2>/dev/null | jq .`
- Always ask the user for API keys and license keys. Never invent credentials.
- A successful `rates quote` is the connectivity test; there is no separate one.
- `products audit --detailed` truncates lists to 500 by default; pass `--limit=0` on large catalogs.
- Label, shipment, and tracking commands need the order ID. Batch commands take `--orders=<ids>`; per-shipment commands take a positional `<shipment-id>` plus `--order=<id>`.
- Settings can also be pre-set via `wp-config.php` constants or environment variables, which helps for staging and deployments.
