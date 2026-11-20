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

namespace OneTeamSoftware\WC\Shipping\Validator\Manufacturer;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Manufacturer information validator
 *
 * Validates manufacturer information settings for international shipments.
 * This is advisory - only appears when manufacturer feature is available
 * and information is missing while international shipping is likely.
 *
 * Required by some carriers for customs declarations.
 */
class ManufacturerInfoValidator extends AbstractValidator
{
	protected string $id = 'manufacturer_info';
	protected string $name = 'Manufacturer Information';
	protected int $priority = 76;
	protected ?string $section = 'manufacturer';
	protected ?string $resultSection = 'manufacturer_info';

	/**
	 * Only validate when manufacturer feature is available and info is missing
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if validation should run
	 */
	public function isEnabled(array $settings): bool
	{
		$adapter = $this->plugin->getAdapter();
		if ($adapter === null || !$adapter->getFeatures()->hasManufacturerFeature()) {
			return false;
		}

		// Check if any manufacturer info is missing
		$manufacturerName = trim($settings['defaultManufacturerName'] ?? '');
		$manufacturerCountry = $settings['defaultManufacturerCountryCode'] ?? '';

		return empty($manufacturerName) || empty($manufacturerCountry);
	}

	/**
	 * Validate manufacturer information
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$warnings = [];

		// Check manufacturer name
		$manufacturerName = trim($settings['defaultManufacturerName'] ?? '');
		if (empty($manufacturerName)) {
			$warnings[] = $this->__('Default Manufacturer Name is not set - required by some carriers for international customs declarations');
		}

		// Check manufacturer country
		$manufacturerCountry = $settings['defaultManufacturerCountryCode'] ?? '';
		if (empty($manufacturerCountry)) {
			$warnings[] = $this->__('Default Manufacturer Country is not set - required for customs declarations');
		}

		// Check manufacturer address (optional but recommended)
		$manufacturerAddress = trim($settings['defaultManufacturerAddress1'] ?? '');
		$manufacturerCity = trim($settings['defaultManufacturerCity'] ?? '');
		$manufacturerPostalCode = trim($settings['defaultManufacturerPostalCode'] ?? '');

		$hasBasicInfo = !empty($manufacturerName) && !empty($manufacturerCountry);
		$hasIncompleteAddress = empty($manufacturerAddress) || empty($manufacturerCity) || empty($manufacturerPostalCode);

		if ($hasBasicInfo && $hasIncompleteAddress) {
			$warnings[] = $this->__('Manufacturer address is incomplete - some carriers may require full address for customs');
		}

		// Check manufacturer website (required by some carriers)
		$manufacturerWebsite = trim($settings['defaultManufacturer'] ?? '');
		if (empty($manufacturerWebsite)) {
			$warnings[] = $this->__('Manufacturer Website URL is not set - required by some carriers');
		} elseif (!filter_var($manufacturerWebsite, FILTER_VALIDATE_URL)) {
			$warnings[] = $this->sprintf(
				'Manufacturer Website URL "%s" is not a valid URL format',
				$manufacturerWebsite
			);
		}

		if (empty($warnings)) {
			return $this->pass($this->__('Manufacturer information configured'));
		}

		return $this->warning(
			$this->__('Manufacturer information incomplete'),
			$warnings,
			$this->__('Complete manufacturer information for international shipments')
		);
	}
}
