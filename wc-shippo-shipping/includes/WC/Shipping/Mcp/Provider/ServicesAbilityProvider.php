<?php

/**
 * Carrier service-catalog abilities.
 *
 * Mirrors the CLI services command.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;

defined('ABSPATH') || exit;

final class ServicesAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-carrier-services',
				__('List carrier services', 'php-wc-shipping'),
				'Return the static carrier service catalog (service_id => service_name) from the adapter.',
				[$this, 'handleListServices'],
				null,
				[
					'services' => ['type' => 'object', 'description' => 'service_id => service_name.'],
				],
			],
		];
	}

	/**
	 * Returns the carrier service catalog from the adapter.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleListServices(array $input): array
	{
		return ['services' => apply_filters(
			HookNames::forMethod($this->pluginId, HookNames::GET_SERVICES),
			[]
		)
		];
	}

	/**
	 * The services this carrier offers.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'carrier';
	}
}
