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
 * Request timeout settings validator
 *
 * Validates API request timeout configuration.
 * This is advisory - checks for suboptimal timeout values.
 *
 * Validation rules based on SETTINGS_REFERENCE.md:
 * - PASS: 15-60 seconds
 * - WARNING: < 10 (may timeout on slow connections)
 * - WARNING: > 120 (long wait for failures)
 * - ERROR: <= 0 (invalid)
 */
class TimeoutSettingsValidator extends AbstractValidator
{
	/**
	 * Timeout thresholds (in seconds)
	 */
	private const TIMEOUT_MIN_ERROR = 0;
	private const TIMEOUT_MIN_WARNING = 10;
	private const TIMEOUT_MAX_WARNING = 120;
	private const TIMEOUT_OPTIMAL_MIN = 15;
	private const TIMEOUT_OPTIMAL_MAX = 60;

	protected string $id = 'timeout_settings';
	protected string $name = 'Timeout Settings';
	protected int $priority = 86;
	protected ?string $section = 'advanced';
	protected ?string $resultSection = 'advanced';

	/**
	 * Only validate when timeout has a problematic value
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if validation should run
	 */
	public function isEnabled(array $settings): bool
	{
		$timeout = $settings['timeout'] ?? null;

		if ($timeout === null || $timeout === '') {
			return false; // Not set, will use default
		}

		$timeoutValue = (int) $timeout;

		// Only show validator if there's an issue
		return $timeoutValue <= self::TIMEOUT_MIN_ERROR
			|| $timeoutValue < self::TIMEOUT_MIN_WARNING
			|| $timeoutValue > self::TIMEOUT_MAX_WARNING;
	}

	/**
	 * Validate timeout settings
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$timeout = $settings['timeout'] ?? null;

		if ($timeout === null || $timeout === '') {
			return $this->pass($this->__('Using default timeout'));
		}

		$timeoutValue = (int) $timeout;

		// Check for invalid value (error)
		if ($timeoutValue <= self::TIMEOUT_MIN_ERROR) {
			return $this->fail(
				$this->__('Request timeout configuration error'),
				[
					$this->sprintf(
						'Request timeout is set to %d seconds - must be greater than 0',
						$timeoutValue
					)
				],
				$this->__('Set timeout to a positive value (recommended: 15-60 seconds)')
			);
		}

		$warnings = [];

		// Check for very short timeout
		if ($timeoutValue < self::TIMEOUT_MIN_WARNING) {
			$warnings[] = $this->sprintf(
				'Request timeout is set to %d seconds - this may cause failures on slow connections. Recommended minimum: %d seconds',
				$timeoutValue,
				self::TIMEOUT_OPTIMAL_MIN
			);
		}

		// Check for very long timeout
		if ($timeoutValue > self::TIMEOUT_MAX_WARNING) {
			$warnings[] = $this->sprintf(
				'Request timeout is set to %d seconds - users may wait too long when API is unresponsive. Recommended maximum: %d seconds',
				$timeoutValue,
				self::TIMEOUT_OPTIMAL_MAX
			);
		}

		if (!empty($warnings)) {
			return $this->warning(
				$this->__('Request timeout may need adjustment'),
				$warnings,
				$this->sprintf('Recommended timeout: %d-%d seconds', self::TIMEOUT_OPTIMAL_MIN, self::TIMEOUT_OPTIMAL_MAX)
			);
		}

		return $this->pass($this->__('Request timeout configured correctly'));
	}
}
