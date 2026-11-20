<?php

/**
 * This program is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License, version 2, as published by
 * the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Validator\CartRates;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use WC_Shipping_Zones;

/**
 * Shipping Zones validator
 *
 * Checks that when shipping zones is enabled, the plugin is added to at least one zone.
 * If not, no shipping rates will be displayed.
 */
class ShippingZonesValidator extends AbstractValidator
{
	protected string $id = 'shipping_zones';
	protected string $name = 'Shipping Zones';
	protected int $priority = 77;
	protected ?string $section = 'displaySettings';
	protected ?string $resultSection = 'cart_rates';

	/**
	 * Validate shipping zones configuration
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		// Check if shipping zones feature is enabled
		$shippingZonesEnabled = filter_var($settings['shippingZones'] ?? null, FILTER_VALIDATE_BOOLEAN);

		if (!$shippingZonesEnabled) {
			return $this->pass($this->__('Using global shipping rates (not zone-based)'));
		}

		if (!class_exists(WC_Shipping_Zones::class)) {
			return $this->pass($this->__('Shipping zones configured'));
		}

		if ($this->isPluginInAnyZone()) {
			return $this->pass($this->__('Plugin added to shipping zone'));
		}

		return $this->warning(
			$this->__('Plugin not added to any shipping zone'),
			[$this->__('Shipping Zones is enabled but the plugin is not added to any zone - no shipping rates will be displayed')],
			$this->__('Add the plugin to at least one shipping zone in WooCommerce > Settings > Shipping > Shipping Zones')
		);
	}

	/**
	 * Check if the plugin is added to any shipping zone
	 *
	 * @return bool True if plugin is found in at least one zone
	 */
	protected function isPluginInAnyZone(): bool
	{
		/** @var array<int, array<string, mixed>> $zones */
		$zones = WC_Shipping_Zones::get_zones();

		foreach ($zones as $zone) {
			if (empty($zone['shipping_methods']) || !is_array($zone['shipping_methods'])) {
				continue;
			}

			/** @var array<int, object{id: string}> $shippingMethods */
			$shippingMethods = $zone['shipping_methods'];
			foreach ($shippingMethods as $shippingMethod) {
				if ($shippingMethod->id === $this->pluginId) {
					return true;
				}
			}
		}

		return false;
	}
}
