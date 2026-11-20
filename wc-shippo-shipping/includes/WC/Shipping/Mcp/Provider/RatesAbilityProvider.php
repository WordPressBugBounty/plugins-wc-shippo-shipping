<?php

/**
 * Cart rates: quote live rates for a product to a destination.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use Throwable;
use WC_Order;

defined('ABSPATH') || exit;

final class RatesAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * Maximum quantity per line item, mirroring RatesCommand::MAX_QUANTITY --
	 * the per-unit packer this feeds allocates a Parcel/Box/Item per unit, so
	 * an unbounded quantity under a read-only grant can exhaust PHP workers.
	 */
	private const MAX_QUANTITY = 1000;

	/**
	 * Default execution time limit in seconds, mirroring RatesCommand's
	 * applyTimeout() default -- carrier rate calls are live HTTP requests.
	 */
	private const TIMEOUT_SECONDS = 30;

	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-cart-rates',
				__('Quote shipping rates', 'php-wc-shipping'),
				'Quote live shipping rates for a product to a full street destination, via the same carrier service call the cart and CLI use.',
				[$this, 'handleQuoteRates'],
				[
					'type' => 'object',
					'properties' => [
						'product_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Product ID.'],
						'quantity' => [
							'type' => 'integer',
							'minimum' => 1,
							'maximum' => self::MAX_QUANTITY,
							'default' => 1,
							'description' => 'Quantity.',
						],
						'country' => [
							'type' => 'string',
							'pattern' => '^[A-Za-z]{2}$',
							'description' => 'ISO-3166 alpha-2 country code (e.g. US).',
						],
						'street' => [
							'type' => 'string',
							'minLength' => 1,
							'description' => 'Destination street address (required by most carriers).',
						],
						'city' => ['type' => 'string', 'description' => 'Destination city.'],
						'postcode' => ['type' => 'string', 'minLength' => 1, 'description' => 'Destination postcode.'],
						'state' => ['type' => 'string', 'description' => 'State/province code.'],
					],
					'required' => ['product_id', 'country', 'street', 'city', 'postcode'],
				],
				[
					'services' => ['type' => 'object', 'description' => 'Priced services keyed by service id, as the carrier returned them.'],
				],
			],
		];
	}

	/**
	 * Quotes shipping rates through the SAME service layer the CLI and the
	 * cart use: a temporary order carrying the destination, then the plugin's
	 * preparePackageForOrder + getServicesForOrder filters. One rate path for
	 * cart, CLI and MCP -- the previous parallel implementation here (zone
	 * matching + per-instance calculate_shipping) could not carry a street
	 * line and returned nothing for street-required carriers (#360).
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleQuoteRates(array $input): array
	{
		$productId = isset($input['product_id']) ? (int) $input['product_id'] : 0;
		$quantity = isset($input['quantity']) ? max(1, min(self::MAX_QUANTITY, (int) $input['quantity'])) : 1;
		$country = isset($input['country']) ? sanitize_text_field((string) $input['country']) : '';
		$street = isset($input['street']) ? sanitize_text_field((string) $input['street']) : '';
		$city = isset($input['city']) ? sanitize_text_field((string) $input['city']) : '';
		$postcode = isset($input['postcode']) ? sanitize_text_field((string) $input['postcode']) : '';
		$state = isset($input['state']) ? sanitize_text_field((string) $input['state']) : '';

		if ($productId <= 0 || $country === '' || $street === '' || $city === '' || $postcode === '') {
			return ['error' => 'product_id, country, street, city and postcode are required.'];
		}

		$product = wc_get_product($productId);
		if ($product === false) {
			return ['error' => sprintf('Product %d not found.', $productId)];
		}

		$vendorId = $this->resolveVendorId();

		// Live carrier calls below; bound the request the same way the CLI's
		// applyTimeout() default does.
		set_time_limit(self::TIMEOUT_SECONDS);

		$order = null;
		$services = [];

		try {
			$order = wc_create_order(['status' => 'pending']);
			if (is_wp_error($order)) {
				return ['error' => 'Failed to create the temporary quote order.'];
			}

			$order->add_product($product, $quantity);
			$order->set_address([
				'first_name' => 'Rate',
				'last_name' => 'Quote',
				'address_1' => $street,
				'city' => $city,
				'state' => $state,
				'postcode' => $postcode,
				'country' => $country,
			], 'shipping');
			$order->calculate_totals();
			$orderId = (int) $order->get_id();

			$package = apply_filters(sprintf('%s_preparePackageForOrder', $this->pluginId), [], $orderId, $vendorId);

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
			return ['error' => 'Failed to quote shipping rates.'];
		} finally {
			// Always remove the temporary order, even if an exception was
			// thrown -- this ability is granted under the read verb, so the
			// write it makes internally must never outlive the call.
			if ($order instanceof WC_Order) {
				$order->delete(true);
			}
		}

		if (empty($services)) {
			return [
				'error' => 'No shipping services returned for this destination and carrier config.'
					. ' Check the zone, credentials and street address.',
			];
		}

		return ['services' => $services];
	}

	/**
	 * Asking the carrier what it costs. Separate from the rest because it is the
	 * one thing worth granting alone -- a quoting agent needs no shipment or
	 * label access -- and because each quote is a metered carrier call.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'cart-rates';
	}
}
