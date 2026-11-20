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
 * Cache settings validator
 *
 * Checks cache configuration for optimal performance.
 * This is advisory - issues won't block saving but will generate warnings.
 *
 * Validation rules based on SETTINGS_REFERENCE.md:
 * - PASS: 86400-604800 (1-7 days)
 * - WARNING: < 3600 (< 1 hour) - excessive API calls
 * - WARNING: > 2592000 (> 30 days) - very stale data
 * - ERROR: < 0 - negative value
 */
class CacheSettingsValidator extends AbstractValidator
{
	/**
	 * Cache expiration thresholds (in seconds)
	 */
	private const EXPIRATION_MIN_WARNING = 3600;      // 1 hour
	private const EXPIRATION_MAX_WARNING = 2592000;   // 30 days
	private const EXPIRATION_OPTIMAL_MIN = 86400;     // 1 day

	protected string $id = 'cache_settings';
	protected string $name = 'Cache Settings';
	protected int $priority = 80;
	protected ?string $section = 'advanced';
	protected ?string $resultSection = 'advanced';

	/**
	 * Validate cache settings
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$errors = [];
		$warnings = [];
		$cacheEnabled = filter_var($settings['cache'] ?? null, FILTER_VALIDATE_BOOLEAN);

		if (!$cacheEnabled) {
			$warnings[] = $this->__('Cache is disabled - this increases API usage and should only be used for debugging');
		}

		$this->validateExpiration($settings, $cacheEnabled, $errors, $warnings);

		if (!empty($errors)) {
			return $this->fail(
				$this->__('Cache settings have configuration errors'),
				$errors,
				$this->__('Fix the cache expiration setting')
			);
		}

		if (!empty($warnings)) {
			return $this->warning(
				$this->__('Cache settings may affect performance'),
				$warnings,
				$this->__('Review cache settings for optimal API performance')
			);
		}

		return $this->pass($this->__('Cache settings optimized'));
	}

	/**
	 * Validate cache expiration setting
	 *
	 * @param array<string, mixed> $settings     Settings array
	 * @param bool $cacheEnabled Whether cache is enabled
	 * @param array<int, string> $errors       Errors array (by reference)
	 * @param array<int, string> $warnings     Warnings array (by reference)
	 * @return void
	 */
	protected function validateExpiration(array $settings, bool $cacheEnabled, array &$errors, array &$warnings): void
	{
		$cacheExpiration = $settings['cacheExpirationInSecs'] ?? null;

		if ($cacheExpiration === null || $cacheExpiration === '') {
			return;
		}

		$expirationValue = intval($cacheExpiration);

		if ($expirationValue < 0) {
			$errors[] = $this->sprintf(
				'Cache expiration is negative (%d seconds) - this is invalid',
				$expirationValue
			);
			return;
		}

		if (!$cacheEnabled || $expirationValue <= 0) {
			return;
		}

		if ($expirationValue < self::EXPIRATION_MIN_WARNING) {
			$warnings[] = $this->sprintf(
				'Cache expiration is set to %s - this may cause excessive API calls. Recommended minimum: 1 hour',
				$this->formatDuration($expirationValue)
			);
		} elseif ($expirationValue > self::EXPIRATION_MAX_WARNING) {
			$warnings[] = $this->sprintf(
				'Cache expiration is set to %s - cached data may become very stale. Recommended maximum: 30 days',
				$this->formatDuration($expirationValue)
			);
		} elseif ($expirationValue < self::EXPIRATION_OPTIMAL_MIN) {
			$warnings[] = $this->sprintf(
				'Cache expiration is set to %s - consider increasing to at least 1 day for production',
				$this->formatDuration($expirationValue)
			);
		}
	}
}
