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

namespace OneTeamSoftware\WC\Shipping\Validator\Adjustments;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Parcel weight adjustments validator
 *
 * Validates weight adjustment settings to prevent configurations
 * that would break rate calculations (zero/negative weight).
 *
 * Settings validated:
 * - weightAdjustment: Fixed weight added/subtracted (in weight units)
 * - weightAdjustmentPercent: Weight multiplier (e.g., 1.5 = 50% increase)
 */
class ParcelAdjustmentsValidator extends AbstractValidator
{
	/**
	 * Validation thresholds for weight multiplier
	 */
	private const MULTIPLIER_ERROR_MIN = 0.1;
	private const MULTIPLIER_ERROR_MAX = 100;
	private const MULTIPLIER_WARNING_VERY_HIGH = 10;
	private const MULTIPLIER_WARNING_HIGH = 3;
	private const MULTIPLIER_WARNING_LOW = 0.5;

	/**
	 * Validation thresholds for weight adjustment (in weight units)
	 */
	private const WEIGHT_ERROR_MIN = -100;
	private const WEIGHT_ERROR_MAX = 500;
	private const WEIGHT_WARNING_MIN = -10;
	private const WEIGHT_WARNING_MAX = 50;

	protected string $id = 'parcel_adjustments';
	protected string $name = 'Parcel Adjustments';
	protected int $priority = 77;
	protected ?string $section = 'adjustments';
	protected ?string $resultSection = 'adjustments';

	/**
	 * Validate weight adjustment settings
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$rawWeightAdjustment = $settings['weightAdjustment'] ?? null;
		$weightAdjustment = ($rawWeightAdjustment !== null && $rawWeightAdjustment !== '') ? floatval($rawWeightAdjustment) : null;
		$rawWeightMultiplier = $settings['weightAdjustmentPercent'] ?? null;
		$weightMultiplier = ($rawWeightMultiplier !== null && $rawWeightMultiplier !== '') ? floatval($rawWeightMultiplier) : null;
		$weightUnit = (string) ($settings['weightUnit'] ?? 'kg');

		$errors = $this->collectErrors($weightMultiplier, $weightAdjustment, $weightUnit);
		if (!empty($errors)) {
			return $this->fail(
				$this->__('Parcel adjustment settings will break rate calculations'),
				$errors,
				$this->__('Review the weight adjustment settings to allow rate calculations to work')
			);
		}

		$warnings = $this->collectWarnings($weightMultiplier, $weightAdjustment, $weightUnit);
		if (!empty($warnings)) {
			return $this->warning(
				$this->__('Parcel adjustment settings may need review'),
				$warnings,
				$this->__('Verify the weight adjustments produce expected shipping rates')
			);
		}

		$details = $this->buildPassDetails($weightMultiplier, $weightAdjustment, $weightUnit);
		if (!empty($details)) {
			return $this->pass(
				$this->__('Parcel adjustments configured'),
				$details
			);
		}

		return $this->pass($this->__('No parcel adjustments configured'));
	}

	/**
	 * Collect error-level issues for weight adjustments
	 *
	 * @param float|null $weightMultiplier Weight multiplier value
	 * @param float|null $weightAdjustment Fixed weight adjustment value
	 * @param string $weightUnit       Weight unit label
	 * @return array<int, string> List of error messages
	 */
	protected function collectErrors(?float $weightMultiplier, ?float $weightAdjustment, string $weightUnit): array
	{
		$errors = [];

		if ($weightMultiplier !== null) {
			if ($weightMultiplier < 0) {
				$errors[] = $this->__(
					'Weight multiplier is negative - this will result in negative weights which breaks rate calculations'
				);
			} elseif ($weightMultiplier > 0 && $weightMultiplier < self::MULTIPLIER_ERROR_MIN) {
				$errors[] = $this->sprintf(
					'Weight multiplier of %s reduces packages to less than 10%% of actual weight - rates will be unrealistically low',
					$this->formatNumber($weightMultiplier)
				);
			} elseif ($weightMultiplier >= self::MULTIPLIER_ERROR_MAX) {
				$errors[] = $this->sprintf(
					'Weight multiplier of %s is extremely high - you likely entered a percentage. For %s%% increase, use %s instead',
					$this->formatNumber($weightMultiplier),
					$this->formatNumber($weightMultiplier),
					$this->formatNumber(1 + ($weightMultiplier / 100))
				);
			}
		}

		if ($weightAdjustment !== null) {
			if ($weightAdjustment < self::WEIGHT_ERROR_MIN) {
				$errors[] = $this->sprintf(
					'Weight adjustment of %s %s will make most packages have zero or negative weight, breaking rate calculations',
					$this->formatNumber($weightAdjustment),
					$weightUnit
				);
			} elseif ($weightAdjustment >= self::WEIGHT_ERROR_MAX) {
				$errors[] = $this->sprintf(
					'Weight adjustment of %s %s is extremely high - this is likely a mistake',
					$this->formatNumber($weightAdjustment),
					$weightUnit
				);
			}
		}

		return $errors;
	}

	/**
	 * Collect warning-level issues for weight adjustments
	 *
	 * @param float|null $weightMultiplier Weight multiplier value
	 * @param float|null $weightAdjustment Fixed weight adjustment value
	 * @param string $weightUnit       Weight unit label
	 * @return array<int, string> List of warning messages
	 */
	protected function collectWarnings(?float $weightMultiplier, ?float $weightAdjustment, string $weightUnit): array
	{
		$warnings = [];

		if ($weightMultiplier !== null) {
			if ($weightMultiplier === 0.0) {
				$warnings[] = $this->__(
					'Weight multiplier is 0 - all packages will have zero weight. This will cause rate calculation errors'
				);
			} elseif ($weightMultiplier > 0 && $weightMultiplier < self::MULTIPLIER_WARNING_LOW) {
				$warnings[] = $this->sprintf(
					'Weight multiplier of %s reduces package weight by %s%% - this is an unusually large reduction',
					$this->formatNumber($weightMultiplier),
					$this->formatNumber((1 - $weightMultiplier) * 100)
				);
			} elseif ($weightMultiplier > self::MULTIPLIER_WARNING_VERY_HIGH && $weightMultiplier < self::MULTIPLIER_ERROR_MAX) {
				$warnings[] = $this->sprintf(
					'Weight multiplier of %s increases weight by %s%% - this seems too high. Did you mean %s%% increase? For that, use %s instead',
					$this->formatNumber($weightMultiplier),
					$this->formatNumber(($weightMultiplier - 1) * 100),
					$this->formatNumber($weightMultiplier),
					$this->formatNumber(1 + ($weightMultiplier / 100))
				);
			} elseif ($weightMultiplier > self::MULTIPLIER_WARNING_HIGH && $weightMultiplier <= self::MULTIPLIER_WARNING_VERY_HIGH) {
				$warnings[] = $this->sprintf(
					'Weight multiplier of %s is very high (weight increased by %s%%). Verify this is intentional',
					$this->formatNumber($weightMultiplier),
					$this->formatNumber(($weightMultiplier - 1) * 100)
				);
			}
		}

		if ($weightAdjustment !== null) {
			if ($weightAdjustment < 0 && $weightAdjustment >= self::WEIGHT_ERROR_MIN && $weightAdjustment < self::WEIGHT_WARNING_MIN) {
				$warnings[] = $this->sprintf(
					'Weight adjustment of %s %s is a large negative value - this could result in zero weight for light packages',
					$this->formatNumber($weightAdjustment),
					$weightUnit
				);
			} elseif ($weightAdjustment > self::WEIGHT_WARNING_MAX && $weightAdjustment < self::WEIGHT_ERROR_MAX) {
				$warnings[] = $this->sprintf(
					'Weight adjustment of %s %s is unusually high - verify this is the intended packaging weight allowance',
					$this->formatNumber($weightAdjustment),
					$weightUnit
				);
			}
		}

		if ($weightMultiplier !== null && $weightMultiplier < 1 && $weightAdjustment !== null && $weightAdjustment < 0) {
			$warnings[] = $this->__(
				'Both reducing weight by multiplier AND subtracting fixed amount - this double reduction may result in very low or zero weight'
			);
		}

		return $warnings;
	}

	/**
	 * Build pass result details describing active adjustments
	 *
	 * @param float|null $weightMultiplier Weight multiplier value
	 * @param float|null $weightAdjustment Fixed weight adjustment value
	 * @param string $weightUnit       Weight unit label
	 * @return array<int, string> List of detail messages
	 */
	protected function buildPassDetails(?float $weightMultiplier, ?float $weightAdjustment, string $weightUnit): array
	{
		$details = [];

		if ($weightMultiplier !== null) {
			if ($weightMultiplier > 1) {
				$details[] = $this->sprintf('Weight increased by %s%%', $this->formatNumber(($weightMultiplier - 1) * 100));
			} elseif ($weightMultiplier < 1) {
				$details[] = $this->sprintf('Weight reduced by %s%%', $this->formatNumber((1 - $weightMultiplier) * 100));
			}
		}

		if ($weightAdjustment !== null) {
			if ($weightAdjustment > 0) {
				$details[] = $this->sprintf('%s %s packaging weight added', $this->formatNumber($weightAdjustment), $weightUnit);
			} elseif ($weightAdjustment < 0) {
				$details[] = $this->sprintf('%s %s deducted from weight', $this->formatNumber(abs($weightAdjustment)), $weightUnit);
			}
		}

		return $details;
	}
}
