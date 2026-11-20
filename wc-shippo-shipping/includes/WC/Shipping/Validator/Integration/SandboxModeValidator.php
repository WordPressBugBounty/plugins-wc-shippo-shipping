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

namespace OneTeamSoftware\WC\Shipping\Validator\Integration;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Sandbox mode validator
 *
 * Warns when sandbox/test mode is enabled as it should not
 * be used in production.
 */
class SandboxModeValidator extends AbstractValidator
{
	protected string $id = 'sandbox_mode';
	protected string $name = 'Sandbox Mode';
	protected int $priority = 84;
	protected ?string $section = 'integration';
	protected ?string $resultSection = 'api_credentials';

	/**
	 * Check if validator is enabled
	 *
	 * Only show when sandbox mode is actually enabled.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if sandbox mode is enabled
	 */
	public function isEnabled(array $settings): bool
	{
		if (!filter_var($settings['sandbox'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			return false;
		}

		$adapter = $this->plugin->getAdapter();
		if ($adapter !== null && !$adapter->getFeatures()->hasSandboxFeature()) {
			return false;
		}

		return true;
	}

	/**
	 * Validate sandbox mode setting
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		return $this->info(
			$this->__('Sandbox mode is active'),
			[
				$this->__('API requests are being sent to the test/sandbox environment.'),
				$this->__('Shipping labels created in sandbox mode are not valid for actual shipments.'),
				$this->__('Rates shown may differ from production rates.'),
				$this->__('Remember to switch to production mode when ready to go live.'),
			]
		);
	}
}
