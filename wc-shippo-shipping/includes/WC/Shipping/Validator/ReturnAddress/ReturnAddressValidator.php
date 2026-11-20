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

namespace OneTeamSoftware\WC\Shipping\Validator\ReturnAddress;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Return address validator
 *
 * Validates that the return address is properly configured
 * when return address feature is enabled.
 */
class ReturnAddressValidator extends AbstractValidator
{
	protected string $id = 'return_address';
	protected string $name = 'Return Address';
	protected int $priority = 35;
	protected ?string $section = 'return_address';
	protected ?string $resultSection = 'return_address';

	/**
	 * Check if validator is enabled
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if validator should run
	 */
	public function isEnabled(array $settings): bool
	{
		// Skip if adapter doesn't support return address feature
		if (!$this->plugin->getAdapter()->getFeatures()->hasReturnAddressFeature()) {
			return false;
		}

		// Only validate if return address is enabled
		return filter_var($settings['return_address']['enabled'] ?? null, FILTER_VALIDATE_BOOLEAN);
	}

	/**
	 * Validate return address configuration
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$issues = $this->validateAddressFields($settings['return_address'] ?? []);

		if (!empty($issues)) {
			return $this->fail(
				$this->__('Return Address is incomplete'),
				$issues,
				$this->__('Complete all required return address fields.')
			);
		}

		return $this->pass($this->__('Return Address configured'));
	}
}
