<?php

/**
 * Product shipping-readiness abilities.
 *
 * Mirrors the CLI products command.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use OneTeamSoftware\WC\Shipping\Service\ProductAuditService;

defined('ABSPATH') || exit;

final class ProductsAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-products-shipping-audit',
				__('Audit product shipping data', 'php-wc-shipping'),
				'Product shipping readiness audit: total physical products, missing weight/dimensions, completeness percentage.',
				[$this, 'handleListProducts'],
				[
					'type' => 'object',
					'properties' => [
						'detailed' => ['type' => 'boolean', 'description' => 'Include per-section lists of incomplete products.'],
						'limit' => [
							'type' => 'integer',
							'minimum' => 0,
							'default' => 500,
							'description' => 'Maximum rows per detailed section (0 = unlimited).',
						],
					],
				],
				[
					'audit' => ['type' => 'object', 'description' => 'Product shipping readiness audit.'],
					// The audit's failure travels back as the declared error, so
					// the error path is a valid output too.
					'error' => ['type' => 'string', 'description' => 'Present only when the audit failed.'],
				],
			],
		];
	}

	/**
	 * Runs the product shipping-readiness audit and returns the structured output.
	 *
	 * The service returns its failures as data -- an 'error' key -- because it
	 * cannot call WP_CLI: this ability runs over HTTP, where WP_CLI does not
	 * exist. The error travels back as the ability's declared 'error' string.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleListProducts(array $input): array
	{
		$detailed = !empty($input['detailed']);
		$limit = isset($input['limit']) ? (int) $input['limit'] : 500;

		$service = new ProductAuditService($this->plugin);
		$output = $service->executeAudit($detailed, $limit);

		if (isset($output['error'])) {
			return ['error' => (string) $output['error']];
		}

		return ['audit' => $output];
	}

	/**
	 * A WooCommerce product audit, not a shipping concern: it reports which
	 * physical products lack the weight and dimensions shipping needs. It joins
	 * the store's existing products row rather than inventing a shipping one --
	 * whoever may read products may read this.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'products';
	}
}
