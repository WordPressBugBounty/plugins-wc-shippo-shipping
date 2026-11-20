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

namespace OneTeamSoftware\WC\Shipping\Validator\ShipmentDefaults;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Shipment defaults advisory validator
 *
 * This is an "advisory" validator that only appears when potential
 * configuration issues are detected. If settings are properly configured,
 * this validator won't show in the validation at all.
 *
 * Checks for:
 * - Missing default tariff (for international shipments)
 * - requireCompanyName enabled (could block B2C checkout)
 * - No fallback dimensions when products might lack them
 * - validateAddress enabled (charges fees)
 * - saturday_delivery enabled (filters out non-Saturday rates)
 * - hold_for_pickup enabled (filters out non-pickup rates)
 * - cod enabled (not supported by all carriers/regions)
 */
class ShipmentDefaultsValidator extends AbstractValidator
{
	protected string $id = 'shipment_defaults';
	protected string $name = 'Shipment Defaults';
	protected int $priority = 75;
	protected ?string $section = 'shipment_defaults';
	protected ?string $resultSection = 'shipment_defaults';

	/**
	 * Validate shipment defaults configuration
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$issues = $this->detectIssues($settings);

		if (empty($issues)) {
			return $this->pass($this->__('Shipment defaults configured'));
		}

		return $this->warning(
			$this->__('Configuration recommendations'),
			$issues,
			$this->__('Review these settings to ensure optimal shipping experience.')
		);
	}

	/**
	 * Detect potential configuration issues
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> List of detected issues
	 */
	protected function detectIssues(array $settings): array
	{
		$issues = [];

		// Check for missing tariff (affects international shipments)
		$issues = array_merge($issues, $this->checkTariff($settings));

		// Check requireCompanyName (could block B2C checkout)
		$issues = array_merge($issues, $this->checkRequireCompanyName($settings));

		// Check for missing fallback dimensions
		$issues = array_merge($issues, $this->checkFallbackDimensions($settings));

		// Check for individual default dimension/weight issues
		$issues = array_merge($issues, $this->checkDefaultDimensionValues($settings));

		// Check minWeight setting
		$issues = array_merge($issues, $this->checkMinWeight($settings));

		// Check validateAddress (charges fees)
		$issues = array_merge($issues, $this->checkValidateAddress($settings));

		// Check delivery options that filter rates
		$issues = array_merge($issues, $this->checkDeliveryOptions($settings));

		return $issues;
	}

	/**
	 * Check if tariff is configured for international shipments
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkTariff(array $settings): array
	{
		$adapter = $this->plugin->getAdapter();
		if ($adapter === null || !$adapter->getFeatures()->hasTariffFeature()) {
			return [];
		}

		// If defaultTariff is empty, warn about it
		if (empty($settings['defaultTariff'])) {
			return [
				$this->__('Default Tariff # not set - required by some carriers for international shipments')
			];
		}

		return [];
	}

	/**
	 * Check if requireCompanyName is enabled
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkRequireCompanyName(array $settings): array
	{
		if (filter_var($settings['requireCompanyName'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			return [
				$this->__('Require Company Name is enabled - customers without a company name will be blocked at checkout')
			];
		}

		return [];
	}

	/**
	 * Check if fallback dimensions are configured
	 *
	 * Products without dimensions need fallbacks, otherwise rate calculations may fail.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkFallbackDimensions(array $settings): array
	{
		$defaultLength = floatval($settings['defaultLength'] ?? 0);
		$defaultWidth = floatval($settings['defaultWidth'] ?? 0);
		$defaultHeight = floatval($settings['defaultHeight'] ?? 0);
		$defaultWeight = floatval($settings['defaultWeight'] ?? 0);

		// All zero means no fallback for products missing dimensions
		if ($defaultLength <= 0 && $defaultWidth <= 0 && $defaultHeight <= 0 && $defaultWeight <= 0) {
			// Only warn if there's no box configured either (boxes provide fallback)
			$boxes = $settings['boxes'] ?? [];
			if (empty($boxes)) {
				return [
					$this->__('No default dimensions/weight configured - products without dimensions may cause rate calculation failures')
				];
			}
		}

		return [];
	}

	/**
	 * Check if validateAddress is enabled
	 *
	 * Address validation often incurs fees, especially for international addresses.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkValidateAddress(array $settings): array
	{
		if (!$this->supportsAddressValidation()) {
			return [];
		}

		if (filter_var($settings['validateAddress'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			return [
				$this->__('Address Validation is enabled - this may incur fees per validation, especially for international addresses')
			];
		}

		return [];
	}

	/**
	 * Check delivery options that filter rates globally
	 *
	 * Options like Saturday delivery, hold for pickup, and COD when enabled
	 * globally will filter out rates that don't support these options.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkDeliveryOptions(array $settings): array
	{
		$issues = [];

		if ($this->supportsSaturdayDelivery() && filter_var($settings['saturday_delivery'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			$issues[] = $this->__('Saturday Delivery is enabled globally - only rates supporting Saturday delivery will be shown');
		}

		if ($this->supportsHoldForPickup() && filter_var($settings['hold_for_pickup'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			$issues[] = $this->__('Hold for Pickup is enabled globally - only rates supporting pickup will be shown');
		}

		if ($this->supportsCod() && filter_var($settings['cod'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			$issues[] = $this->__(
				'Cash on Delivery (COD) is enabled globally - only rates supporting COD will be shown (not available in all regions)'
			);
		}

		return $issues;
	}

	/**
	 * Check whether address validation is supported.
	 *
	 * @return bool True when the adapter supports address validation
	 */
	protected function supportsAddressValidation(): bool
	{
		$adapter = $this->plugin->getAdapter();
		return $adapter !== null && $adapter->getFeatures()->hasAddressValidationFeature();
	}

	/**
	 * Check whether Saturday delivery is supported.
	 *
	 * @return bool True when the adapter supports Saturday delivery
	 */
	protected function supportsSaturdayDelivery(): bool
	{
		$adapter = $this->plugin->getAdapter();
		return $adapter !== null && $adapter->getFeatures()->hasSaturdayDeliveryFeature();
	}

	/**
	 * Check whether hold for pickup is supported.
	 *
	 * @return bool True when the adapter supports hold for pickup
	 */
	protected function supportsHoldForPickup(): bool
	{
		$adapter = $this->plugin->getAdapter();
		return $adapter !== null && $adapter->getFeatures()->hasHoldForPickupFeature();
	}

	/**
	 * Check whether COD is supported.
	 *
	 * @return bool True when the adapter supports COD
	 */
	protected function supportsCod(): bool
	{
		$adapter = $this->plugin->getAdapter();
		return $adapter !== null && $adapter->getFeatures()->hasCodFeature();
	}

	/**
	 * Check individual default dimension/weight values
	 *
	 * Warns when specific defaults are set to problematic values.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkDefaultDimensionValues(array $settings): array
	{
		$issues = [];
		$dimensionUnit = (string) ($settings['dimension_unit'] ?? 'in');
		$weightUnit = (string) ($settings['weight_unit'] ?? 'lbs');

		$maxReasonableDimension = ($dimensionUnit === 'cm') ? 300 : 120;
		$maxReasonableWeight = ($weightUnit === 'kg') ? 70 : 150;

		$checks = [
			['key' => 'defaultLength', 'label' => 'Length', 'unit' => $dimensionUnit, 'max' => $maxReasonableDimension],
			['key' => 'defaultWidth', 'label' => 'Width', 'unit' => $dimensionUnit, 'max' => $maxReasonableDimension],
			['key' => 'defaultHeight', 'label' => 'Height', 'unit' => $dimensionUnit, 'max' => $maxReasonableDimension],
			['key' => 'defaultWeight', 'label' => 'Weight', 'unit' => $weightUnit, 'max' => $maxReasonableWeight],
		];

		foreach ($checks as $check) {
			$issues = array_merge($issues, $this->checkDefaultValue($settings, $check));
		}

		return $issues;
	}

	/**
	 * Check minWeight setting
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<int, string> Issues found
	 */
	protected function checkMinWeight(array $settings): array
	{
		$issues = [];
		$minWeight = $settings['minWeight'] ?? null;
		$weightUnit = $settings['weight_unit'] ?? 'lbs';

		if ($minWeight === null || $minWeight === '') {
			return [];
		}

		$minWeightValue = floatval($minWeight);
		$minWeightStr = (string) $minWeight;
		$weightUnitStr = (string) $weightUnit;

		// Negative minWeight is an error
		if ($minWeightValue < 0) {
			$issues[] = $this->sprintf(
				'Minimum Weight is negative (%s %s) - this is invalid',
				$minWeightStr,
				$weightUnitStr
			);
		}

		// Very high minWeight may indicate a mistake
		$maxReasonableMinWeight = ($weightUnitStr === 'kg') ? 5 : 10; // 5kg or 10lbs
		if ($minWeightValue > $maxReasonableMinWeight) {
			$issues[] = $this->sprintf(
				'Minimum Weight (%s %s) is unusually high - this will apply to all packages',
				$minWeightStr,
				$weightUnitStr
			);
		}

		return $issues;
	}

	/**
	 * Check a single default dimension/weight value for issues
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @param array<string, mixed> $check    Check configuration with key, label, unit, and max
	 * @return array<int, string> Issues found
	 */
	protected function checkDefaultValue(array $settings, array $check): array
	{
		$key = (string) $check['key'];
		$value = $settings[$key] ?? null;

		if ($value === null || $value === '') {
			return [];
		}

		$floatValue = floatval($value);
		$valueStr = (string) $value;
		$label = (string) $check['label'];
		$unit = (string) $check['unit'];
		$max = floatval($check['max']);
		$issues = [];

		if ($floatValue < 0) {
			$issues[] = $this->sprintf(
				'Default %s is negative (%s %s) - this will cause rate calculation errors',
				$label,
				$valueStr,
				$unit
			);
		}

		if ($floatValue > $max) {
			$issues[] = $this->sprintf(
				'Default %s (%s %s) is unusually large - verify this is intentional',
				$label,
				$valueStr,
				$unit
			);
		}

		return $issues;
	}
}
