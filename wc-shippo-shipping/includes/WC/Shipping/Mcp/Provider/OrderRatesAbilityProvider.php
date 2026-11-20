<?php

/**
 * Live rates for an existing order.
 *
 * Separate from cart rates because they answer different questions for
 * different callers: this one prices an order that already exists, the other
 * quotes a product to a destination before anything is bought. Bundling them
 * meant a quoting agent could also read every order it named.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use Throwable;

defined('ABSPATH') || exit;

final class OrderRatesAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-order-rates',
				__('Get shipping rates for an order', 'php-wc-shipping'),
				'Get live shipping rates for an existing order via the same preparePackageForOrder / getServicesForOrder hooks the CLI uses.',
				[$this, 'handleGetRates'],
				[
					'type' => 'object',
					'properties' => [
						'order_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'The WooCommerce order ID.'],
					],
					'required' => ['order_id'],
				],
				[
					'services' => [
						'type' => 'object',
						'description' => 'Available services with rates for the order, keyed by service ID.',
					],
				],
			],
		];
	}

	/**
	 * Returns live rates for an existing order via the same hooks the CLI uses.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleGetRates(array $input): array
	{
		$orderId = isset($input['order_id']) ? (int) $input['order_id'] : 0;
		$vendorId = $this->resolveVendorId();

		if ($orderId <= 0) {
			return ['error' => 'order_id is required.'];
		}

		if (wc_get_order($orderId) === false) {
			return ['error' => sprintf('Order %d not found.', $orderId)];
		}

		try {
			$package = apply_filters(
				sprintf('%s_preparePackageForOrder', $this->pluginId),
				[],
				$orderId,
				$vendorId
			);

			if (empty($package)) {
				return ['error' => sprintf('No package could be prepared for order %d.', $orderId)];
			}

			$services = apply_filters(
				sprintf('%s_getServicesForOrder', $this->pluginId),
				[],
				$orderId,
				$package,
				$vendorId
			);

			if (empty($services)) {
				return ['error' => sprintf('No shipping services found for order %d.', $orderId)];
			}

			return ['services' => $services];
		} catch (Throwable $throwable) {
			return ['error' => sprintf('Failed to get rates for order %d.', $orderId)];
		}
	}

	/**
	 * Rates for an order that already exists.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'order-rates';
	}
}
