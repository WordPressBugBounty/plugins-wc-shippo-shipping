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

namespace OneTeamSoftware\WC\Shipping\Validator\Automation;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Automation settings validator
 *
 * Validates automation interval and limit settings to prevent:
 * - Excessive API calls from too-frequent intervals
 * - Timeouts from processing too many items at once
 * - Delayed updates from too-long intervals
 */
class AutomationSettingsValidator extends AbstractValidator
{
	/**
	 * Interval thresholds (in seconds)
	 */
	private const TRACKING_INTERVAL_MIN = 900;      // 15 minutes
	private const TRACKING_INTERVAL_MAX = 86400;    // 24 hours
	private const TRACKING_INTERVAL_OPTIMAL_MIN = 1800;   // 30 minutes (matches default)
	private const TRACKING_INTERVAL_OPTIMAL_MAX = 43200;  // 12 hours

	private const EXPORT_INTERVAL_MIN = 60;         // 1 minute
	private const EXPORT_INTERVAL_MAX = 7200;       // 2 hours
	private const EXPORT_INTERVAL_OPTIMAL_MIN = 300;      // 5 minutes
	private const EXPORT_INTERVAL_OPTIMAL_MAX = 3600;     // 1 hour

	/**
	 * Limit thresholds
	 */
	private const LIMIT_MIN = 5;
	private const LIMIT_MAX = 500;
	private const LIMIT_ABSOLUTE_MAX = 1000;
	private const LIMIT_OPTIMAL_MIN = 10;
	private const LIMIT_OPTIMAL_MAX = 100;

	protected string $id = 'automation_settings';
	protected string $name = 'Automation Settings';
	protected int $priority = 80;
	protected ?string $section = 'automation';
	protected ?string $resultSection = 'cron';

	/**
	 * Only validate when automation features are enabled
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if any automation feature is enabled
	 */
	public function isEnabled(array $settings): bool
	{
		return filter_var($settings['updateShipmentsEnabled'] ?? null, FILTER_VALIDATE_BOOLEAN)
			|| filter_var($settings['createOrderEnabled'] ?? null, FILTER_VALIDATE_BOOLEAN)
			|| filter_var($settings['importShipmentsEnabled'] ?? null, FILTER_VALIDATE_BOOLEAN);
	}

	/**
	 * Validate automation settings
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$errors = [];
		$warnings = [];

		// Validate tracking (updateShipments) settings
		if (filter_var($settings['updateShipmentsEnabled'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			$this->validateIntervalSetting(
				$settings,
				'updateShipmentsCronTaskInterval',
				$this->__('Auto tracking interval'),
				self::TRACKING_INTERVAL_MIN,
				self::TRACKING_INTERVAL_MAX,
				self::TRACKING_INTERVAL_OPTIMAL_MIN,
				self::TRACKING_INTERVAL_OPTIMAL_MAX,
				$errors,
				$warnings
			);

			$this->validateIntervalSetting(
				$settings,
				'updateShipmentsFetchInterval',
				$this->__('Shipment fetch interval'),
				self::TRACKING_INTERVAL_MIN,
				self::TRACKING_INTERVAL_MAX,
				self::TRACKING_INTERVAL_OPTIMAL_MIN,
				self::TRACKING_INTERVAL_OPTIMAL_MAX,
				$errors,
				$warnings
			);

			$this->validateLimitSetting(
				$settings,
				'updateShipmentsMaxLimit',
				$this->__('Auto tracking max shipments'),
				$errors,
				$warnings
			);
		}

		// Validate order export (createOrder) settings
		if (filter_var($settings['createOrderEnabled'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			$this->validateIntervalSetting(
				$settings,
				'createOrderCronTaskInterval',
				$this->__('Order export interval'),
				self::EXPORT_INTERVAL_MIN,
				self::EXPORT_INTERVAL_MAX,
				self::EXPORT_INTERVAL_OPTIMAL_MIN,
				self::EXPORT_INTERVAL_OPTIMAL_MAX,
				$errors,
				$warnings
			);

			$this->validateLimitSetting(
				$settings,
				'createOrderMaxLimit',
				$this->__('Order export max orders'),
				$errors,
				$warnings
			);
		}

		// Validate shipment import settings
		if (filter_var($settings['importShipmentsEnabled'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
			$this->validateIntervalSetting(
				$settings,
				'importShipmentsCronTaskInterval',
				$this->__('Shipment import interval'),
				self::EXPORT_INTERVAL_MIN,
				self::EXPORT_INTERVAL_MAX,
				self::EXPORT_INTERVAL_OPTIMAL_MIN,
				self::EXPORT_INTERVAL_OPTIMAL_MAX,
				$errors,
				$warnings
			);

			$this->validateLimitSetting(
				$settings,
				'importShipmentsMaxLimit',
				$this->__('Shipment import max shipments'),
				$errors,
				$warnings
			);
		}

		// Return appropriate result based on severity
		if (!empty($errors)) {
			return $this->fail(
				$this->__('Automation settings have configuration errors'),
				$errors,
				$this->__('Fix the automation interval and limit settings to prevent failures')
			);
		}

		if (!empty($warnings)) {
			return $this->warning(
				$this->__('Automation settings may need adjustment'),
				$warnings,
				$this->__('Review automation settings for optimal performance')
			);
		}

		return $this->pass($this->__('Automation settings configured correctly'));
	}

	/**
	 * Validate an interval setting
	 *
	 * @param array<string, mixed> $settings    Settings array
	 * @param string $key         Setting key
	 * @param string $label       Human-readable label
	 * @param int $absoluteMin Minimum allowed value (below = error)
	 * @param int $absoluteMax Maximum allowed value (above = warning)
	 * @param int $optimalMin  Optimal minimum (below = warning)
	 * @param int $optimalMax  Optimal maximum (above = warning)
	 * @param array<int, string> $errors      Errors array (by reference)
	 * @param array<int, string> $warnings    Warnings array (by reference)
	 * @return void
	 */
	protected function validateIntervalSetting(
		array $settings,
		string $key,
		string $label,
		int $absoluteMin,
		int $absoluteMax,
		int $optimalMin,
		int $optimalMax,
		array &$errors,
		array &$warnings
	): void {
		$value = $this->getNumericIntValue($settings, $key);

		if ($value === null) {
			return; // Not set, use defaults
		}

		if ($value <= 0) {
			$errors[] = $this->sprintf(
				'%s is set to %d - must be greater than 0',
				$label,
				$value
			);
			return;
		}

		if ($value < $absoluteMin) {
			$warnings[] = $this->sprintf(
				'%s is set to %d seconds (%s) - this may cause excessive API calls. Minimum recommended: %d seconds (%s)',
				$label,
				$value,
				$this->formatDuration($value),
				$absoluteMin,
				$this->formatDuration($absoluteMin)
			);
		} elseif ($value > $absoluteMax) {
			$warnings[] = $this->sprintf(
				'%s is set to %d seconds (%s) - updates may be significantly delayed. Maximum recommended: %d seconds (%s)',
				$label,
				$value,
				$this->formatDuration($value),
				$absoluteMax,
				$this->formatDuration($absoluteMax)
			);
		} elseif ($value < $optimalMin) {
			$warnings[] = $this->sprintf(
				'%s is set to %d seconds (%s) - consider increasing to at least %d seconds (%s) to reduce API usage',
				$label,
				$value,
				$this->formatDuration($value),
				$optimalMin,
				$this->formatDuration($optimalMin)
			);
		}
	}

	/**
	 * Validate a limit setting
	 *
	 * @param array<string, mixed> $settings Settings array
	 * @param string $key      Setting key
	 * @param string $label    Human-readable label
	 * @param array<int, string> $errors   Errors array (by reference)
	 * @param array<int, string> $warnings Warnings array (by reference)
	 * @return void
	 */
	protected function validateLimitSetting(
		array $settings,
		string $key,
		string $label,
		array &$errors,
		array &$warnings
	): void {
		$value = $this->getNumericIntValue($settings, $key);

		if ($value === null) {
			return; // Not set, use defaults
		}

		if ($value <= 0) {
			$errors[] = $this->sprintf(
				'%s is set to %d - must be greater than 0',
				$label,
				$value
			);
			return;
		}

		if ($value > self::LIMIT_ABSOLUTE_MAX) {
			$errors[] = $this->sprintf(
				'%s is set to %d - this exceeds the maximum allowed value of %d',
				$label,
				$value,
				self::LIMIT_ABSOLUTE_MAX
			);
		} elseif ($value > self::LIMIT_MAX) {
			$warnings[] = $this->sprintf(
				'%s is set to %d - this may cause timeouts or hit API limits. Recommended maximum: %d',
				$label,
				$value,
				self::LIMIT_MAX
			);
		} elseif ($value < self::LIMIT_MIN) {
			$warnings[] = $this->sprintf(
				'%s is set to %d - this may be too slow for high-volume stores. Recommended minimum: %d',
				$label,
				$value,
				self::LIMIT_MIN
			);
		}
	}

	/**
	 * Get an integer value from settings
	 *
	 * @param array<string, mixed> $settings Settings array
	 * @param string $key      Setting key
	 * @return int|null The integer value or null if not set
	 */
	protected function getNumericIntValue(array $settings, string $key): ?int
	{
		$raw = $settings[$key] ?? null;
		$value = ($raw !== null && $raw !== '') ? floatval($raw) : null;
		return $value !== null ? (int) $value : null;
	}
}
