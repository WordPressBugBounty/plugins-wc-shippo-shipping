<?php

/**
 * Carrier feature abilities.
 *
 * Mirrors the CLI features command.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use OneTeamSoftware\WC\Shipping\Service\FeaturesService;

defined('ABSPATH') || exit;

final class FeaturesAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-carrier-features',
				__('List carrier features', 'php-wc-shipping'),
				'Iterate all known feature names and report whether this carrier supports each.',
				[$this, 'handleListFeatures'],
				null,
				[
					'features' => ['type' => 'object', 'description' => 'Feature name => supported boolean.'],
				],
			],
		];
	}

	/**
	 * Lists supported carrier features via the same featureList / has{Feature} hooks.
	 *
	 * Mirrors FeaturesCommand::__invoke minus the WP_CLI rendering: iterate the
	 * FREE feature list (FEATURE_NAMES minus PRO_ONLY_FEATURES), pass it through
	 * the featureList filter so a PRO overlay can advertise label features, then
	 * check each has{FeatureName}Feature hook.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleListFeatures(array $input): array
	{
		$service = new FeaturesService($this->plugin);

		return ['features' => $service->collectFeatureSupport()];
	}

	/**
	 * What this carrier supports.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'carrier';
	}
}
