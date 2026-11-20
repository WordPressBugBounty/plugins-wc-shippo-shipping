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

namespace OneTeamSoftware\WC\Shipping\Validator\Origin;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Origin address validator
 *
 * Validates that the origin/from address is properly configured
 * with all required fields for shipping rate calculations.
 */
class OriginAddressValidator extends AbstractValidator
{
	protected string $id = 'origin_address';
	protected string $name = 'Ship From';
	protected int $priority = 30;
	protected ?string $section = 'origin';
	protected ?string $resultSection = 'origin_address';

	/**
	 * Check if validator is enabled
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if validator should run
	 */
	public function isEnabled(array $settings): bool
	{
		// Skip if adapter doesn't have origin feature
		if (!$this->plugin->getAdapter()->getFeatures()->hasOriginFeature()) {
			return false;
		}

		// Skip if using seller address (marketplace mode)
		if (filter_var($settings['useSellerAddress'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			return false;
		}

		return true;
	}

	/**
	 * Validate origin address configuration
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$issues = $this->validateAddressFields($settings['origin'] ?? []);

		if (!empty($issues)) {
			return $this->fail(
				$this->__('From Address is incomplete'),
				$issues,
				$this->__('Complete all required address fields to enable shipping rate calculations.')
			);
		}

		return $this->pass($this->__('From Address configured'));
	}
}
