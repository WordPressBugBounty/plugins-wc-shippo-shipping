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

/**
 * Seller Address Compatibility Validator
 *
 * Checks for configuration conflicts between shipping zone field overrides
 * and the "Use Seller Address" (marketplace) feature.
 */
class SellerAddressCompatibilityValidator extends AbstractValidator
{
	protected string $id = 'seller_address_compatibility';
	protected string $name = 'Seller Address Compatibility';
	protected int $priority = 78;
	protected ?string $section = 'displaySettings';
	protected ?string $resultSection = 'cart_rates';

	/**
	 * Check if validator is enabled
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if validator should run
	 */
	public function isEnabled(array $settings): bool
	{
		if (!$this->supportsSellerAddress()) {
			return false;
		}

		// Only validate when both features are enabled
		if (!filter_var($settings['useSellerAddress'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			return false;
		}

		if (!filter_var($settings['shippingZones'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			return false;
		}

		// Only validate if shipping zone fields are configured
		return !empty($settings['shippingZoneFields']) && is_array($settings['shippingZoneFields']);
	}

	/**
	 * Validate seller address compatibility
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$errors = [];
		$shippingZoneFields = (array) $settings['shippingZoneFields'];

		// Check for origin field override - incompatible with seller address
		if (in_array('origin', $shippingZoneFields, true)) {
			$errors[] = $this->__('Overwriting From Address in shipping zones is not compatible with Use Seller Address feature');
		}

		// Check for services field override - incompatible with seller address
		if (in_array('services', $shippingZoneFields, true)) {
			$errors[] = $this->__('Overwriting Services in shipping zones is not compatible with Use Seller Address feature');
		}

		if (!empty($errors)) {
			return $this->fail(
				$this->__('Shipping Zone configuration conflict'),
				$errors,
				$this->__('Disable conflicting shipping zone field overrides or the Use Seller Address feature')
			);
		}

		return $this->pass($this->__('Seller address settings compatible'));
	}

	/**
	 * Check whether seller address support is available.
	 *
	 * @return bool True when the adapter supports seller address quoting
	 */
	protected function supportsSellerAddress(): bool
	{
		$adapter = $this->plugin->getAdapter();
		return $adapter !== null && $adapter->getFeatures()->hasUseSellerAddressFeature();
	}
}
