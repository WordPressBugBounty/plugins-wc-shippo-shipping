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

namespace OneTeamSoftware\WC\Shipping\Validator\Advanced;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Debug mode validator
 *
 * Warns when debug mode is enabled as it should only be
 * used temporarily for troubleshooting.
 */
class DebugModeValidator extends AbstractValidator
{
	protected string $id = 'debug_mode';
	protected string $name = 'Debug Mode';
	protected int $priority = 85;
	protected ?string $section = 'advanced';
	protected ?string $resultSection = 'advanced';

	/**
	 * Check if validator is enabled
	 *
	 * Only show when debug mode is actually enabled.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if debug mode is enabled
	 */
	public function isEnabled(array $settings): bool
	{
		return filter_var($settings['debug'] ?? null, FILTER_VALIDATE_BOOLEAN);
	}

	/**
	 * Validate debug mode setting
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		return $this->warning(
			$this->__('Debug mode is enabled'),
			[
				$this->__('Debug mode generates extensive logging that can slow down your site.'),
				$this->__('Sensitive information may be logged which could be a security concern.'),
			],
			$this->__('Disable debug mode after troubleshooting is complete.')
		);
	}
}
