<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Service\FeaturesService;

/**
 * Lists features supported by the shipping carrier adapter.
 *
 * Iterates all known feature names and checks whether each is supported
 * via the plugin's has{FeatureName}Feature filter hooks.
 *
 * The BASE iteration list excludes the pro-only label features defined in
 * {@see HookNames::PRO_ONLY_FEATURES}; a PRO overlay subscribes to the
 * {$pluginId}_featureList filter to advertise them. A FREE build has no
 * subscriber, so its output stays rating-only and the FREE CLI never
 * advertises label capabilities the build cannot deliver.
 *
 * ## OPTIONS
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
 * ## EXAMPLES
 *
 *     # List all features
 *     wp wc-shippo-shipping features
 *
 *     # List features as JSON
 *     wp wc-shippo-shipping features --format=json
 */
class FeaturesCommand extends AbstractCommand
{
	/**
	 * Reports feature support; this command only formats it.
	 */
	private FeaturesService $featuresService;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		parent::__construct($plugin);

		$this->featuresService = new FeaturesService($plugin);
	}

	/**
	 * List all features and their support status.
	 *
	 * The iteration list starts as FEATURE_NAMES minus the pro-only label
	 * features (HookNames::PRO_ONLY_FEATURES), then passes through the
	 * {$pluginId}_featureList filter so a PRO overlay can advertise the
	 * label features. FREE builds have no subscriber and stay rating-only.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);

		$features = [];
		foreach ($this->featuresService->collectFeatureSupport() as $featureName => $isSupported) {
			$features[$featureName] = $isSupported ? 'yes' : 'no';
		}

		$this->outputKeyValue($features, $format, ['feature', 'supported']);
	}
}
