<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use Throwable;
use WC_Order;
use WC_Product;
use WC_Product_Simple;
use WC_Shipping;
use WC_Shipping_Rate;
use WP_CLI;

/**
 * Gets live shipping rates for an order or product/destination combination.
 *
 * Prepares the package for the given order, then retrieves available
 * shipping services (rates) via the plugin's filter hooks.
 *
 * ## EXAMPLES
 *
 *     # Get rates for order 123
 *     wp wc-shippo-shipping rates get --order=123
 *
 *     # Get rates for a vendor-specific shipment
 *     wp wc-shippo-shipping rates get --order=123 --vendor=5
 *
 *     # Get rates as JSON
 *     wp wc-shippo-shipping rates get --order=123 --format=json
 *
 *     # Quote rates for products without an existing order
 *     wp wc-shippo-shipping rates quote --products=9405 --destination="123 Main St, San Francisco, CA 94105, US"
 *
 *     # Quote rates for multiple products with different quantities
 *     wp wc-shippo-shipping rates quote --products=9405:2,9406:5 --destination="456 Oak Ave, Toronto, ON M5H 2X1, CA"
 *
 *     # Quote rates by address only (works in free edition - no order/products needed)
 *     wp wc-shippo-shipping rates quote --country=US --postcode=10001 --state=NY
 *
 *     # Quote rates by address with a specific weight (in the store's weight unit)
 *     wp wc-shippo-shipping rates quote --country=CA --postcode=M5H2X1 --weight=2
 *
 *     # Quote rates by address using a real product for dimensions/weight
 *     wp wc-shippo-shipping rates quote --country=US --postcode=94105 --product=9405
 */
class RatesCommand extends AbstractCommand
{
	/**
	 * Maximum quantity per product line item to prevent OOM on large orders.
	 */
	protected const MAX_QUANTITY = 1000;

	/**
	 * Default --timeout in seconds applied when the option is missing or negative.
	 */
	private const DEFAULT_TIMEOUT = 30;

	/**
	 * Get shipping rates for an order.
	 *
	 * ## OPTIONS
	 *
	 * --order=<id>
	 * : The WooCommerce order ID.
	 *
	 * [--vendor=<id>]
	 * : The vendor ID for multi-vendor setups.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - count
	 * ---
	 *
	 * [--timeout=<seconds>]
	 * : PHP execution time limit in seconds for the rate retrieval. Use 0 for unlimited.
	 * ---
	 * default: 30
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     # Get rates for order 123
	 *     wp wc-shippo-shipping rates get --order=123
	 *
	 *     # Get rates as JSON
	 *     wp wc-shippo-shipping rates get --order=123 --format=json
	 *
	 *     # Get rates with a 60-second timeout
	 *     wp wc-shippo-shipping rates get --order=123 --timeout=60
	 *
	 * @param array<int, string> $args
	 * @param array<string, mixed> $assocArgs
	 * @return void
	 */
	public function get(array $args, array $assocArgs): void
	{
		if (empty($assocArgs['order'])) {
			WP_CLI::error('Please specify an order ID with --order=<id>.');
			return;
		}

		$orderId = (int) $assocArgs['order'];
		$vendorId = isset($assocArgs['vendor']) ? (int) $assocArgs['vendor'] : 0;
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);

		$order = wc_get_order($orderId);
		if ($order === false) {
			WP_CLI::error(sprintf('Order %d not found.', $orderId));
			return;
		}

		$this->applyTimeout($assocArgs);

		try {
			// Step 1: Prepare package for order
			$package = apply_filters(
				sprintf('%s_preparePackageForOrder', $this->pluginId),
				[],
				$orderId,
				$vendorId
			);

			if (empty($package)) {
				WP_CLI::warning(sprintf('No package could be prepared for order %d.', $orderId));
				return;
			}

			// Step 2: Get services/rates for the order
			$services = apply_filters(
				sprintf('%s_getServicesForOrder', $this->pluginId),
				[],
				$orderId,
				$package,
				$vendorId
			);

			if (empty($services)) {
				WP_CLI::warning(sprintf('No shipping services found for order %d.', $orderId));
				return;
			}

			$rows = $this->formatServices($services);

			$this->outputRecords($rows, ['service', 'cost', 'days'], $format);
		} catch (Throwable $throwable) {
			WP_CLI::error(sprintf('Failed to get rates for order %d: %s', $orderId, $throwable->getMessage()));
			return;
		}
	}

	/**
	 * Get shipping rate quotes for arbitrary products and destinations.
	 *
	 * Supports two modes: products mode (pass --products and --destination)
	 * and address mode (pass --country and --postcode).
	 *
	 * ## OPTIONS
	 *
	 * [--products=<ids>]
	 * : Comma-separated product IDs with optional quantities, e.g. 9405 or
	 *   9405:2,9406:5. Default quantity is 1. Max 1000 per item. Products mode
	 *   only.
	 *
	 * [--destination=<address>]
	 * : Full destination address: "street, city, state ZIP, country". Street, city, state, and ZIP are required. Products mode only.
	 *
	 * [--country=<code>]
	 * : Destination ISO-3166 country code (e.g. US, CA). Address mode. Required for address mode.
	 *
	 * [--state=<code>]
	 * : Destination state/province code (e.g. NY, ON). Address mode.
	 *
	 * [--city=<name>]
	 * : Destination city. Address mode.
	 *
	 * [--street=<address>]
	 * : Destination street address. Address mode. Some carriers (e.g. FedEx) reject a rate request without a street.
	 *
	 * [--name=<name>]
	 * : Destination recipient name. Address mode. Passed through as given (never fabricated).
	 *
	 * [--company=<company>]
	 * : Destination company. Address mode. A company (or name) can change the quote — carriers rate commercial vs residential addresses differently.
	 *
	 * [--phone=<phone>]
	 * : Destination phone. Address mode. Some carriers/services require it.
	 *
	 * [--postcode=<code>]
	 * : Destination postcode/ZIP. Address mode. Required for address mode.
	 *
	 * [--weight=<n>]
	 * : Synthetic package weight, in the store's configured weight unit (woocommerce_weight_unit, default lbs). Address mode only.
	 * ---
	 * default: 1
	 * ---
	 *
	 * [--product=<id>]
	 * : Use a real product (for its weight/dimensions) instead of the synthetic --weight parcel. Address mode only.
	 *
	 * [--vendor=<id>]
	 * : The vendor ID for multi-vendor setups. Products mode only.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - count
	 * ---
	 *
	 * [--timeout=<seconds>]
	 * : PHP execution time limit in seconds for the rate retrieval. Use 0 for unlimited.
	 * ---
	 * default: 30
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     # Products mode: quote rates for product(s) to a specific address
	 *     wp wc-shippo-shipping rates quote --products=9405 --destination="123 Main St, San Francisco, CA 94105, US"
	 *
	 *     # Address mode: quote by destination country/postcode only (works in free and PRO)
	 *     wp wc-shippo-shipping rates quote --country=US --postcode=10001 --state=NY
	 *
	 * @param array<int, string>  $args
	 * @param array<string, mixed> $assocArgs
	 * @return void
	 */
	public function quote(array $args, array $assocArgs): void
	{
		// Address mode: --country/--postcode (works in free + PRO). Products mode
		// takes precedence when --products is given, so a defaulted --weight (which
		// WP-CLI populates from the synopsis) does not force address mode.
		if (
			empty($assocArgs['products'])
			&& (!empty($assocArgs['country']) || !empty($assocArgs['postcode']) || isset($assocArgs['weight']) || isset($assocArgs['product']))
		) {
			$this->quoteByAddress($assocArgs);
			return;
		}

		if (empty($assocArgs['products'])) {
			WP_CLI::error('Please specify product IDs with --products=<ids>.');
			return;
		}

		if (empty($assocArgs['destination'])) {
			WP_CLI::error('Please specify a destination with --destination="<street, city, state ZIP, country>".');
			return;
		}

		$items = $this->parseProducts((string) $assocArgs['products']);

		if (empty($items)) {
			WP_CLI::error('No valid product IDs found in --products.');
			return;
		}

		$validationResult = $this->validateQuoteProducts($items);
		if (!empty($validationResult['invalidIds'])) {
			WP_CLI::error(sprintf(
				'Product(s) not found: %s. Use "wp wc product list" to find valid IDs.',
				implode(', ', $validationResult['invalidIds'])
			));
			return;
		}

		if (!empty($validationResult['incompleteProducts'])) {
			WP_CLI::warning(sprintf(
				"Products with incomplete shipping data (rates may be inaccurate):\n  %s\n  Run /audit-products to research and fix product data.",
				implode("\n  ", $validationResult['incompleteProducts'])
			));
		}

		$rawAddress = (string) $assocArgs['destination'];
		$address = $this->parseAddress($rawAddress);

		$addressValidation = $this->validateQuoteAddress($address, $rawAddress);
		if ($addressValidation['error'] !== '') {
			WP_CLI::error($addressValidation['error']);
			return;
		}

		if (!empty($addressValidation['warnings'])) {
			foreach ($addressValidation['warnings'] as $warning) {
				WP_CLI::warning($warning);
			}
		}

		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);
		$vendorId = isset($assocArgs['vendor']) ? (int) $assocArgs['vendor'] : 0;

		// Show what we're quoting
		$productSummary = implode(', ', array_map(static function (array $item): string {
			return sprintf('%dx product %d', $item['qty'], $item['id']);
		}, $items));

		WP_CLI::log(sprintf(
			'Quoting rates for %s (%.2f %s) to %s...',
			$productSummary,
			$validationResult['totalWeight'],
			$this->getStoreUnits()['weight'],
			$this->formatAddressSummary($address)
		));

		$this->applyTimeout($assocArgs);

		try {
			// Create a temporary order
			$order = wc_create_order();
			if (is_wp_error($order)) {
				WP_CLI::error(sprintf('Failed to create temporary order: %s', $order->get_error_message()));
				return;
			}

			foreach ($items as $item) {
				$order->add_product(wc_get_product($item['id']), $item['qty']);
			}

			// Apply optional real recipient fields (never fabricated) so a full
			// address can be quoted; a company/name affects commercial pricing.
			if (isset($assocArgs['name'])) {
				[$address['first_name'], $address['last_name']] = $this->splitName((string) $assocArgs['name']);
			}
			if (isset($assocArgs['company'])) {
				$address['company'] = trim((string) $assocArgs['company']);
			}
			if (isset($assocArgs['phone'])) {
				$address['phone'] = trim((string) $assocArgs['phone']);
			}

			$order->set_address($address, 'shipping');
			$order->calculate_totals();
			$orderId = $order->get_id();

			// Get rates via the hooks
			$package = apply_filters(
				sprintf('%s_preparePackageForOrder', $this->pluginId),
				[],
				$orderId,
				$vendorId
			);

			$services = [];
			if (!empty($package)) {
				$services = apply_filters(
					sprintf('%s_getServicesForOrder', $this->pluginId),
					[],
					$orderId,
					$package,
					$vendorId
				);
			}
		} catch (Throwable $throwable) {
			WP_CLI::error(sprintf('Failed to get rate quotes: %s', $throwable->getMessage()));
			return;
		} finally {
			// Always remove the temporary order, even if an exception was thrown
			if (isset($order) && $order instanceof WC_Order) {
				$order->delete(true);
			}
		}

		if (empty($services)) {
			if (!empty($addressValidation['incompleteParts'])) {
				WP_CLI::error(sprintf(
					'No rates returned. Try a full address: --destination="<street, city, state ZIP, country>". Got: "%s"',
					$rawAddress
				));
			} else {
				WP_CLI::error('No shipping services found. Check that the product has weight/dimensions and the carrier supports this route.');
			}
			return;
		}

		$rows = $this->formatServices($services);

		$this->outputRecords($rows, ['service', 'cost', 'days'], $format);
	}

	/**
	 * Apply the --timeout option to the PHP execution time limit.
	 *
	 * Reads the --timeout associative argument (default 30 seconds, 0 = unlimited)
	 * and applies it via set_time_limit() before a potentially long-running rate
	 * retrieval. Negative values are treated as the default.
	 *
	 * Note: this is a one-shot CLI command, so the previous time limit is
	 * intentionally NOT restored afterwards; the process exits when the command
	 * finishes. No arbitrary upper cap is imposed so legitimate long quotes can
	 * complete; callers control the bound explicitly via --timeout.
	 *
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	protected function applyTimeout(array $assocArgs): void
	{
		$timeout = isset($assocArgs['timeout']) ? (int) $assocArgs['timeout'] : self::DEFAULT_TIMEOUT;

		if ($timeout < 0) {
			$timeout = self::DEFAULT_TIMEOUT;
		}

		// set_time_limit(0) removes the limit entirely (unlimited); a positive
		// value sets the maximum number of seconds the script may run.
		set_time_limit($timeout);
	}

	/**
	 * Parse a product list string into id/qty pairs.
	 *
	 * Accepts formats: "9405" (qty 1), "9405:3" (qty 3), "9405:2,9406:5"
	 * Quantity is clamped to [1, MAX_QUANTITY]. A present but non-numeric
	 * quantity (e.g. "9405:abc") is rejected with a clear error rather than
	 * silently defaulting to 1.
	 *
	 * @param string $input comma-separated product specs
	 * @return array<int, array{id: int, qty: int}>
	 */
	protected function parseProducts(string $input): array
	{
		$items = [];
		$specs = array_map('trim', explode(',', $input));

		foreach ($specs as $spec) {
			if ($spec === '') {
				continue;
			}

			if (strpos($spec, ':') !== false) {
				[$rawId, $rawQty] = explode(':', $spec, 2);
				$rawQty = trim($rawQty);

				if ($rawQty === '' || !ctype_digit($rawQty)) {
					WP_CLI::error(sprintf(
						'Invalid quantity "%s" in --products spec "%s". Use a positive whole number, e.g. "%s:2", or omit ":qty" for quantity 1.',
						$rawQty,
						$spec,
						trim($rawId)
					));
					continue;
				}

				$id = (int) trim($rawId);
				$qty = max(1, min(static::MAX_QUANTITY, (int) $rawQty));
			} else {
				$id = (int) $spec;
				$qty = 1;
			}

			if ($id > 0) {
				$items[] = ['id' => $id, 'qty' => $qty];
			}
		}

		return $items;
	}

	/**
	 * Parse a full address string into a WooCommerce address array.
	 *
	 * Accepts formats:
	 *   "123 Main St, San Francisco, CA 94105, US"
	 *   "123 Main St, San Francisco, CA, 94105, US"  (state and ZIP split by comma)
	 *   "San Francisco, CA 94105, US"
	 *   "94105, US"
	 *   "94105"
	 *
	 * Handles ZIP+4 (94105-1234) and Canadian postal codes (M5H 2X1).
	 *
	 * When the input is too ambiguous to parse confidently (for example a
	 * two-part input whose first token does not look like a postcode), this
	 * method reports a clear WP_CLI::error rather than silently mis-assigning
	 * fields.
	 *
	 * @param string $input full or partial address
	 * @return array<string, string> WooCommerce-compatible address array
	 */
	protected function parseAddress(string $input): array
	{
		$parts = array_map('trim', explode(',', $input));
		$parts = $this->mergeStateZipParts($parts);

		$address = [
			'first_name' => '',
			'last_name' => '',
			'company' => '',
			'address_1' => '',
			'address_2' => '',
			'city' => '',
			'state' => '',
			'postcode' => '',
			'country' => 'US',
		];

		if (count($parts) === 1) {
			$singlePart = $parts[0];
			// Check if it's a country code (2 letters, not a ZIP)
			if (preg_match('/^[A-Za-z]{2}$/', $singlePart) && !preg_match('/^\d/', $singlePart)) {
				$address['country'] = strtoupper($singlePart);
			} elseif (preg_match('/\s/', $singlePart)) {
				// A merged "STATE ZIP" token (e.g. "CA 94105") with no country.
				$this->parseStateZip($singlePart, $address);
			} else {
				$address['postcode'] = $singlePart;
			}
		} elseif (count($parts) === 2) {
			// "94105, US" or "ZIP, country" -- only valid when the first token
			// looks like a postcode (or merged "STATE ZIP"); otherwise it is too
			// ambiguous (e.g. "San Francisco, US") to assign confidently.
			if ($this->looksLikePostcodeOrStateZip($parts[0])) {
				$this->parseStateZip($parts[0], $address);
				$address['country'] = strtoupper($parts[1]);
			} else {
				WP_CLI::error(sprintf(
					// phpcs:ignore Generic.Files.LineLength.TooLong -- error message string
					'Could not confidently parse address "%s". Expected format: --destination="street, city, state ZIP, country" (e.g. "123 Main St, San Francisco, CA 94105, US").',
					$input
				));
			}
		} elseif (count($parts) === 3) {
			// "San Francisco, CA 94105, US" -- city, state+zip, country
			$address['city'] = $parts[0];
			$address['country'] = strtoupper(trim($parts[2]));
			$this->parseStateZip($parts[1], $address);
		} elseif (count($parts) === 4) {
			// "123 Main St, San Francisco, CA 94105, US" -- full address
			$address['address_1'] = $parts[0];
			$address['city'] = $parts[1];
			$address['country'] = strtoupper(trim($parts[3]));
			$this->parseStateZip($parts[2], $address);
		} else {
			// 5+ parts: "123 Main St, Apt 4B, San Francisco, CA 94105, US"
			$address['address_1'] = $parts[0];
			$address['address_2'] = $parts[1];
			$address['city'] = $parts[count($parts) - 3];
			$address['country'] = strtoupper(trim($parts[count($parts) - 1]));
			$this->parseStateZip($parts[count($parts) - 2], $address);
		}

		return $address;
	}

	/**
	 * Parse a "STATE ZIP" string like "CA 94105" into state and postcode.
	 *
	 * Handles US ZIP (94105), US ZIP+4 (94105-1234), and Canadian postal codes (M5H 2X1).
	 *
	 * @param string                 $input
	 * @param array<string, string>  $address
	 * @return void
	 */
	protected function parseStateZip(string $input, array &$address): void
	{
		$input = trim($input);

		// US state + ZIP or ZIP+4: "CA 94105" or "CA 94105-1234"
		if (preg_match('/^([A-Za-z]{2,3})\s+(\d{3,5}(?:-\d{1,4})?)$/', $input, $matches)) {
			$address['state'] = strtoupper($matches[1]);
			$address['postcode'] = $matches[2];
		} elseif (preg_match('/^([A-Za-z]{2,3})\s+([A-Z]\d[A-Z]\s?\d[A-Z]\d)$/i', $input, $matches)) {
			// Canadian postal code: "ON M5H 2X1"
			$address['state'] = strtoupper($matches[1]);
			$address['postcode'] = strtoupper(trim($matches[2]));
		} elseif (preg_match('/^\d{3,5}(?:-\d{1,4})?$/', $input)) {
			// Just a ZIP or ZIP+4 without state: "94105" or "94105-1234"
			$address['postcode'] = $input;
		} else {
			// Fallback: treat entire string as postcode
			$address['postcode'] = $input;
		}
	}

	/**
	 * Merge a comma-split "state, ZIP" into a single "STATE ZIP" token.
	 *
	 * Handles the common case where a user separates the state and the
	 * postcode with a comma, e.g. "123 Main St, San Francisco, CA, 94105, US".
	 * When a part looks like a bare 2-letter state and the next part looks like
	 * a postcode, the two are collapsed into one "CA 94105" token so the rest
	 * of the parser can treat it like the well-formed "state ZIP" form.
	 *
	 * @param array<int, string> $parts comma-split address parts (already trimmed)
	 * @return array<int, string> parts with any state/ZIP split merged
	 */
	protected function mergeStateZipParts(array $parts): array
	{
		$merged = [];
		$count = count($parts);

		for ($index = 0; $index < $count; $index++) {
			$currentPart = $parts[$index];
			$nextPart = $parts[$index + 1] ?? null;

			$isBareState = preg_match('/^[A-Za-z]{2,3}$/', $currentPart) === 1;
			$nextIsPostcode = $nextPart !== null && $this->looksLikePostcode($nextPart);

			if ($isBareState && $nextIsPostcode) {
				$merged[] = $currentPart . ' ' . $nextPart;
				$index++;
				continue;
			}

			$merged[] = $currentPart;
		}

		return $merged;
	}

	/**
	 * Determine whether a token looks like a US or Canadian postcode.
	 *
	 * @param string $token candidate postcode token
	 * @return bool
	 */
	protected function looksLikePostcode(string $token): bool
	{
		$token = trim($token);

		// US ZIP / ZIP+4: "94105" or "94105-1234"
		if (preg_match('/^\d{3,5}(?:-\d{1,4})?$/', $token)) {
			return true;
		}

		// Canadian postal code: "M5H 2X1" or "M5H2X1"
		if (preg_match('/^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/', $token)) {
			return true;
		}

		return false;
	}

	/**
	 * Determine whether a token looks like a postcode or a "STATE ZIP" combo.
	 *
	 * Used to decide whether a two-part input ("X, country") is confident
	 * enough to parse as "postcode, country".
	 *
	 * @param string $token candidate token
	 * @return bool
	 */
	protected function looksLikePostcodeOrStateZip(string $token): bool
	{
		$token = trim($token);

		if ($this->looksLikePostcode($token)) {
			return true;
		}

		// "CA 94105", "CA 94105-1234", or "ON M5H 2X1"
		if (preg_match('/^[A-Za-z]{2,3}\s+\d{3,5}(?:-\d{1,4})?$/', $token)) {
			return true;
		}

		if (preg_match('/^[A-Za-z]{2,3}\s+[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/', $token)) {
			return true;
		}

		return false;
	}

	/**
	 * Format an address array into a human-readable summary string.
	 *
	 * @param array<string, string> $address WooCommerce address array
	 * @return string
	 */
	protected function formatAddressSummary(array $address): string
	{
		$parts = array_filter([
			$address['address_1'] ?? '',
			$address['city'] ?? '',
			trim(($address['state'] ?? '') . ' ' . ($address['postcode'] ?? '')),
			$address['country'] ?? '',
		], static function (string $part): bool {
			return $part !== '';
		});

		return implode(', ', $parts);
	}

	/**
	 * Format services data into display rows.
	 *
	 * Each service may be a scalar rate array or a more complex structure.
	 * Normalizes into service, cost, days columns (which also become the JSON/CSV
	 * keys when rendered via WP_CLI\Utils\format_items()).
	 *
	 * @param array<mixed, mixed> $services raw services data from the filter
	 * @return array<int, array<string, string>>
	 */
	protected function formatServices(array $services): array
	{
		$rows = [];

		foreach ($services as $serviceId => $service) {
			$row = [
				'service' => '',
				'cost' => '',
				'days' => '',
			];

			if (is_array($service)) {
				$row['service'] = $service['label'] ?? $service['name'] ?? (string) $serviceId;
				$row['cost'] = $this->formatCost($service['cost'] ?? $service['rate'] ?? null);
				$row['days'] = $this->formatDays($service['days'] ?? $service['delivery_days'] ?? $service['estimatedDays'] ?? null);
			} elseif (is_string($service)) {
				// Service is a formatted string like "USPS Ground Advantage ( 20.44 )"
				$row['service'] = (string) $serviceId;
				$row['cost'] = $service;

				// Try to extract the numeric cost from the TRAILING "( cost )" at
				// end of string so labels like "Priority (2 day) ( 20.44 )" keep
				// the correct cost instead of capturing the first parenthesised number.
				if (preg_match('/\(\s*([\d.]+)\s*\)\s*$/', $service, $matches)) {
					$row['service'] = trim(preg_replace('/\s*\(\s*[\d.]+\s*\)\s*$/', '', $service));
					$row['cost'] = $matches[1];
				} else {
					$row['service'] = $service;
					$row['cost'] = '';
				}
			} else {
				$row['service'] = (string) $serviceId;
			}

			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * Format a cost value for display.
	 *
	 * @param mixed $cost
	 * @return string
	 */
	protected function formatCost($cost): string
	{
		if ($cost === null) {
			return '';
		}

		if (is_numeric($cost)) {
			return (string) round((float) $cost, 2);
		}

		return (string) $cost;
	}

	/**
	 * Format a delivery days value for display.
	 *
	 * @param mixed $days
	 * @return string
	 */
	protected function formatDays($days): string
	{
		if ($days === null) {
			return '';
		}

		if (is_array($days)) {
			return implode('-', array_map('strval', $days));
		}

		return (string) $days;
	}

	/**
	 * Validate product specs for a quote request.
	 *
	 * Checks that all products exist, collects any that are missing weight
	 * or dimensions, and computes total weight for the quote summary.
	 *
	 * @param array<int, array{id: int, qty: int}> $items Parsed product id/qty pairs
	 * @return array{invalidIds: array<int, int>, incompleteProducts: array<int, string>, totalWeight: float}
	 */
	private function validateQuoteProducts(array $items): array
	{
		$invalidIds = [];
		$incompleteProducts = [];
		$totalWeight = 0.0;

		foreach ($items as $item) {
			$product = wc_get_product($item['id']);
			if (!$product) {
				$invalidIds[] = $item['id'];
				continue;
			}

			$weight = (float) $product->get_weight();
			$length = (float) $product->get_length();
			$width = (float) $product->get_width();
			$height = (float) $product->get_height();

			$totalWeight += $weight * $item['qty'];

			if ($weight <= 0 || $length <= 0 || $width <= 0 || $height <= 0) {
				$missing = [];
				if ($weight <= 0) {
					$missing[] = 'weight';
				}
				if ($length <= 0 || $width <= 0 || $height <= 0) {
					$missing[] = 'dimensions';
				}
				$incompleteProducts[] = sprintf(
					'Product %d (%s): missing %s',
					$item['id'],
					$product->get_name(),
					implode(' and ', $missing)
				);
			}
		}

		return [
			'invalidIds' => $invalidIds,
			'incompleteProducts' => $incompleteProducts,
			'totalWeight' => $totalWeight,
		];
	}

	/**
	 * Validate a parsed destination address for a quote request.
	 *
	 * Returns an error string (empty if valid), a list of warning strings
	 * for incomplete but usable addresses, and the incomplete parts list
	 * for use in later error messages when no rates are returned.
	 *
	 * @param array<string, string>  $address
	 * @param string                 $rawAddress
	 * @return array{error: string, warnings: array<int, string>, incompleteParts: array<int, string>}
	 */
	private function validateQuoteAddress(array $address, string $rawAddress): array
	{
		// Validate required fields
		$missingFields = [];
		if (empty($address['postcode'])) {
			$missingFields[] = 'ZIP/postcode';
		}

		if (empty($address['country'])) {
			$missingFields[] = 'country';
		}

		if (!empty($missingFields)) {
			return [
				'error' => sprintf(
					// phpcs:ignore Generic.Files.LineLength.TooLong -- error message string
					'Address is missing required field(s): %s. Expected format: --destination="<street, city, state ZIP, country>" (e.g. "123 Main St, San Francisco, CA 94105, US").',
					implode(', ', $missingFields)
				),
				'warnings' => [],
				'incompleteParts' => [],
			];
		}

		// Check for incomplete but usable address
		$incompleteParts = [];
		if (empty($address['address_1'])) {
			$incompleteParts[] = 'street address';
		}

		if (empty($address['city'])) {
			$incompleteParts[] = 'city';
		}

		if (empty($address['state'])) {
			$incompleteParts[] = 'state';
		}

		$warnings = [];
		if (!empty($incompleteParts)) {
			$warnings[] = sprintf(
				'Address is missing %s. Some carriers require a full address to return rates. Parsed: %s',
				implode(', ', $incompleteParts),
				$this->formatAddressSummary($address)
			);
		}

		return [
			'error' => '',
			'warnings' => $warnings,
			'incompleteParts' => $incompleteParts,
		];
	}

	/**
	 * Quote rates by destination address (works in free and PRO editions).
	 *
	 * Builds a minimal WooCommerce shipping package from the --country,
	 * --state, --city, --postcode flags plus a synthetic (or --product)
	 * content entry, then invokes the WooCommerce cart pipeline via
	 * WC_Shipping::calculate_shipping_for_package(), which is the same code
	 * path used by the storefront cart/checkout. This path does NOT depend
	 * on the pro-only `<id>_preparePackageForOrder` / `<id>_getServicesForOrder`
	 * filters, so it returns real rates on a free install as well.
	 *
	 * Real-world WC constraint: the plugin's shipping method MUST be added
	 * to a shipping zone whose location matches the destination (country /
	 * state / postcode). If no zone matches, WC will not invoke the method
	 * and no rates are returned. This matches cart behaviour.
	 *
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	private function quoteByAddress(array $assocArgs): void
	{
		$country = isset($assocArgs['country']) ? strtoupper((string) $assocArgs['country']) : '';
		$postcode = isset($assocArgs['postcode']) ? trim((string) $assocArgs['postcode']) : '';
		$state = isset($assocArgs['state']) ? trim((string) $assocArgs['state']) : '';
		$city = isset($assocArgs['city']) ? trim((string) $assocArgs['city']) : '';

		if ($country === '') {
			WP_CLI::error('Please specify --country=<code> (e.g. US, CA) for address mode.');
			return;
		}

		if ($postcode === '') {
			WP_CLI::error('Please specify --postcode=<code> for address mode.');
			return;
		}

		$weight = isset($assocArgs['weight']) ? (float) $assocArgs['weight'] : 1.0;
		if ($weight <= 0) {
			WP_CLI::error('--weight must be a positive number.');
			return;
		}

		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);
		$units = $this->getStoreUnits();

		$contents = [];
		$productId = isset($assocArgs['product']) ? (int) $assocArgs['product'] : 0;
		if ($productId > 0) {
			$product = wc_get_product($productId);
			if ($product === false) {
				WP_CLI::error(sprintf('Product %d not found.', $productId));
				return;
			}

			$contents[] = $this->buildPackageItem($product, 1);
			$contentsSummary = sprintf('product %d (%s)', $productId, $product->get_name());
		} else {
			$product = $this->buildSyntheticQuoteProduct($weight);
			$contents[] = $this->buildPackageItem($product, 1);
			$contentsSummary = sprintf('synthetic parcel, %.2f %s', $weight, $units['weight']);
		}

		// Pass through only real values the caller supplies — this command is a real
		// rate API and never fabricates address data. A full address (street + name/
		// company + phone) yields the most meaningful quote: some carriers (e.g. FedEx)
		// will not rate without a street, and a company/name changes commercial vs
		// residential pricing. Absent fields stay empty; the diagnostic below reports
		// what a carrier required.
		$street = isset($assocArgs['street']) ? trim((string) $assocArgs['street']) : '';
		$company = isset($assocArgs['company']) ? trim((string) $assocArgs['company']) : '';
		$phone = isset($assocArgs['phone']) ? trim((string) $assocArgs['phone']) : '';
		[$firstName, $lastName] = $this->splitName(isset($assocArgs['name']) ? (string) $assocArgs['name'] : '');

		$destination = [
			'first_name' => $firstName,
			'last_name' => $lastName,
			'company' => $company,
			'country' => $country,
			'state' => $state,
			'city' => $city,
			'postcode' => $postcode,
			'address' => $street,
			'address_1' => $street,
			'address_2' => '',
			'phone' => $phone,
		];

		$package = [
			'contents' => $contents,
			'contents_cost' => 0,
			'destination' => $destination,
			'applied_coupons' => [],
			'cart_hash' => '',
		];

		$addressSummary = trim(sprintf('%s %s %s', $city, $state, $postcode));
		if ($addressSummary === '') {
			$addressSummary = $country;
		} else {
			$addressSummary .= ', ' . $country;
		}

		WP_CLI::log(sprintf('Quoting rates for %s to %s...', $contentsSummary, $addressSummary));

		$this->applyTimeout($assocArgs);

		try {
			$shipping = $this->ensureShippingInstance();
			if ($shipping === null) {
				WP_CLI::error('WooCommerce shipping is not available.');
				return;
			}

			$result = $shipping->calculate_shipping_for_package($package);

			$pluginRates = [];
			if (is_array($result) && isset($result['rates']) && is_array($result['rates'])) {
				foreach ($result['rates'] as $rateId => $rate) {
					if ($rate instanceof WC_Shipping_Rate && $this->isPluginRate($rate)) {
						$pluginRates[(string) $rateId] = $rate;
					}
				}
			}
		} catch (Throwable $throwable) {
			WP_CLI::error(sprintf('Failed to get rate quotes: %s', $throwable->getMessage()));
			return;
		}

		if (empty($pluginRates)) {
			$streetHint = ($street === '')
				? ' Some carriers (e.g. FedEx) require a full street address to rate — add --street="123 Main St".'
				: '';
			// phpcs:ignore Generic.Files.LineLength.TooLong -- user-facing diagnostic
			WP_CLI::warning('No shipping services found. Ensure the method is registered in a shipping zone that matches the destination, and the carrier credentials/services are configured.' . $streetHint);
			return;
		}

		$rows = $this->formatShippingRates($pluginRates);

		$this->outputRecords($rows, ['service', 'cost', 'days'], $format);
	}

	/**
	 * Build a WooCommerce cart-style package item from a product and quantity.
	 *
	 * Mirrors the minimal shape WC_Shipping::calculate_shipping_for_package()
	 * expects inside `contents`: a `data` WC_Product plus the quantity and
	 * line totals WC core would populate for a real cart item.
	 *
	 * @param WC_Product  $product
	 * @param int         $quantity
	 * @return array<string, mixed>
	 */
	private function buildPackageItem(WC_Product $product, int $quantity): array
	{
		return [
			'data' => $product,
			'quantity' => $quantity,
			'line_total' => 0,
			'line_subtotal' => 0,
		];
	}

	/**
	 * Construct a transient (unsaved) WC_Product_Simple carrying only a weight.
	 *
	 * Used when --product is omitted in address mode. The Packer's
	 * default-dimension filter (configured via the method's settings) fills
	 * in length/width/height when the product does not provide them, so we
	 * only need to seed the weight. `needs_shipping()` returns true as long
	 * as the weight is greater than zero.
	 *
	 * @param float $weight weight in the store's configured weight unit
	 * @return WC_Product_Simple
	 */
	private function buildSyntheticQuoteProduct(float $weight): WC_Product_Simple
	{
		$product = new WC_Product_Simple();
		$product->set_name('CLI Synthetic Quote Product');
		$product->set_weight($weight);

		return $product;
	}

	/**
	 * Split a full name into first and last name for a WooCommerce address.
	 *
	 * The first whitespace-separated token becomes the first name and the
	 * remainder the last name; a single-token name goes entirely into the first
	 * name. Empty input yields two empty strings — a name is never fabricated.
	 *
	 * @param string $name full name (may be empty)
	 * @return array{0: string, 1: string} [firstName, lastName]
	 */
	private function splitName(string $name): array
	{
		$name = trim($name);
		if ($name === '') {
			return ['', ''];
		}

		$parts = preg_split('/\s+/', $name, 2);

		return [$parts[0] ?? '', $parts[1] ?? ''];
	}

	/**
	 * Resolve the WC_Shipping singleton, initializing it if WC has not yet.
	 *
	 * In a WP-CLI context WC() is bootstrapped (the existing products mode
	 * already relies on wc_create_order()), but the `shipping` property may
	 * be lazy-initialized. This guards against a null or wrong-type value.
	 *
	 * @return WC_Shipping|null
	 */
	private function ensureShippingInstance(): ?WC_Shipping
	{
		// WC() always returns the container; it is the `shipping` property that
		// may not be initialised yet, which the check below covers.
		$woocommerce = WC();

		if (isset($woocommerce->shipping) && $woocommerce->shipping instanceof WC_Shipping) {
			return $woocommerce->shipping;
		}

		if (!class_exists(WC_Shipping::class)) {
			return null;
		}

		$shipping = new WC_Shipping();
		$woocommerce->shipping = $shipping;

		return $shipping;
	}

	/**
	 * Determine whether a returned WC_Shipping_Rate belongs to this plugin.
	 *
	 * WC composes a rate's method_id as `<shipping_method_id>:<instance_id>`,
	 * e.g. `wc-ups-shipping:1`. When multiple shipping plugins are registered
	 * we only want to surface rates produced by this plugin's method.
	 *
	 * @param WC_Shipping_Rate $rate
	 * @return bool
	 */
	private function isPluginRate(WC_Shipping_Rate $rate): bool
	{
		$methodId = (string) $rate->get_method_id();
		if ($methodId === $this->pluginId) {
			return true;
		}

		return strpos($methodId, $this->pluginId . ':') === 0;
	}

	/**
	 * Convert WC_Shipping_Rate objects into display rows.
	 *
	 * Reuses formatServices() by reshaping each WC_Shipping_Rate into the
	 * associative-array form formatServices() expects (`label`, `cost`).
	 * `days` is not populated because WC_Shipping_Rate does not carry
	 * delivery-time data; carriers that expose it as rate meta surface it
	 * through the pro path's order-quote pipeline instead.
	 *
	 * @param array<string|int, WC_Shipping_Rate> $rates
	 * @return array<int, array<string, string>>
	 */
	private function formatShippingRates(array $rates): array
	{
		$services = [];
		foreach ($rates as $rateId => $rate) {
			$services[$rateId] = [
				'label' => (string) $rate->get_label(),
				'cost' => (string) $rate->get_cost(),
			];
		}

		return $this->formatServices($services);
	}
}
