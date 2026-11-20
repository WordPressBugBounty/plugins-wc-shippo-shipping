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
 * Rate adjustments validator
 *
 * Validates shipping rate adjustment settings to prevent
 * configurations that would break checkout.
 *
 * Settings validated:
 * - priceAdjustment: Fixed amount added to rates
 * - priceAdjustmentPercent: Rate multiplier
 *
 * Note: minRateCost, maxRateCost, and maxShippingRates are validated by CartRatesValidator.
 */
class RateAdjustmentsValidator extends AbstractValidator
{
	/**
	 * Validation thresholds for rate multiplier
	 */
	private const MULTIPLIER_ERROR_MAX = 100;
	private const MULTIPLIER_WARNING_VERY_HIGH = 10;
	private const MULTIPLIER_WARNING_HIGH = 5;
	private const MULTIPLIER_WARNING_LOW = 0.1;

	/**
	 * Validation thresholds for price adjustment
	 */
	private const PRICE_ERROR_MIN = -100;
	private const PRICE_ERROR_MAX = 500;
	private const PRICE_WARNING_MIN = -50;
	private const PRICE_WARNING_MAX = 50;

	protected string $id = 'rate_adjustments';
	protected string $name = 'Rate Adjustments';
	protected int $priority = 76;
	protected ?string $section = 'adjustments';
	protected ?string $resultSection = 'adjustments';

	/**
	 * Validate rate adjustment settings
	 *
	 * Note: This validator only validates priceAdjustment and priceAdjustmentPercent.
	 * minRateCost, maxRateCost, and maxShippingRates are validated by CartRatesValidator.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$rawPriceAdjustment = $settings['priceAdjustment'] ?? null;
		$priceAdjustment = ($rawPriceAdjustment !== null && $rawPriceAdjustment !== '') ? floatval($rawPriceAdjustment) : null;
		$rawPriceMultiplier = $settings['priceAdjustmentPercent'] ?? null;
		$priceMultiplier = ($rawPriceMultiplier !== null && $rawPriceMultiplier !== '') ? floatval($rawPriceMultiplier) : null;

		$errors = $this->collectErrors($priceMultiplier, $priceAdjustment);
		if (!empty($errors)) {
			return $this->fail(
				$this->__('Rate adjustment settings will break shipping rate display'),
				$errors,
				$this->__('Review the highlighted settings to allow shipping rates to display')
			);
		}

		$warnings = $this->collectWarnings($priceMultiplier, $priceAdjustment);
		if (!empty($warnings)) {
			return $this->warning(
				$this->__('Rate adjustment settings may need review'),
				$warnings,
				$this->__('Verify the adjustments produce expected shipping rates for your customers')
			);
		}

		$details = $this->buildPassDetails($priceMultiplier, $priceAdjustment);
		if (!empty($details)) {
			return $this->pass(
				$this->__('Rate adjustments configured'),
				$details
			);
		}

		return $this->pass($this->__('No rate adjustments configured'));
	}

	/**
	 * Collect error-level issues for rate adjustments
	 *
	 * @param float|null $priceMultiplier Rate multiplier value
	 * @param float|null $priceAdjustment Fixed price adjustment value
	 * @return array<int, string> List of error messages
	 */
	protected function collectErrors(?float $priceMultiplier, ?float $priceAdjustment): array
	{
		$errors = [];

		if ($priceMultiplier !== null) {
			if ($priceMultiplier < 0) {
				$errors[] = $this->__(
					'Rate multiplier is negative - this will result in negative shipping costs which breaks checkout'
				);
			} elseif ($priceMultiplier >= self::MULTIPLIER_ERROR_MAX) {
				$errors[] = $this->sprintf(
					'Rate multiplier of %s is extremely high - you likely entered a percentage. For %s%% markup, use %s instead',
					$this->formatNumber($priceMultiplier),
					$this->formatNumber($priceMultiplier),
					$this->formatNumber(1 + ($priceMultiplier / 100))
				);
			}
		}

		if ($priceAdjustment !== null) {
			if ($priceAdjustment < self::PRICE_ERROR_MIN) {
				$errors[] = $this->sprintf(
					'Price adjustment of %s will make most shipping rates negative, breaking checkout',
					$this->formatPrice($priceAdjustment)
				);
			} elseif ($priceAdjustment >= self::PRICE_ERROR_MAX) {
				$errors[] = $this->sprintf(
					'Price adjustment of %s is extremely high - this is likely a mistake. Did you mean %s?',
					$this->formatPrice($priceAdjustment),
					$this->formatPrice($priceAdjustment / 100)
				);
			}
		}

		return $errors;
	}

	/**
	 * Collect warning-level issues for rate adjustments
	 *
	 * @param float|null $priceMultiplier Rate multiplier value
	 * @param float|null $priceAdjustment Fixed price adjustment value
	 * @return array<int, string> List of warning messages
	 */
	protected function collectWarnings(?float $priceMultiplier, ?float $priceAdjustment): array
	{
		$warnings = [];

		if ($priceMultiplier !== null) {
			if ($priceMultiplier === 0.0) {
				$warnings[] = $this->__(
					'Rate multiplier is 0 - all shipping rates will be free. If this is intentional, ignore this warning'
				);
			} elseif ($priceMultiplier > 0 && $priceMultiplier < self::MULTIPLIER_WARNING_LOW) {
				$warnings[] = $this->sprintf(
					'Rate multiplier of %s applies a %s%% discount - this is an unusually large reduction',
					$this->formatNumber($priceMultiplier),
					$this->formatNumber((1 - $priceMultiplier) * 100)
				);
			} elseif ($priceMultiplier > self::MULTIPLIER_WARNING_VERY_HIGH && $priceMultiplier < self::MULTIPLIER_ERROR_MAX) {
				$warnings[] = $this->sprintf(
					'Rate multiplier of %s increases rates by %s%% - this seems too high. Did you mean %s%% markup? For that, use %s instead',
					$this->formatNumber($priceMultiplier),
					$this->formatNumber(($priceMultiplier - 1) * 100),
					$this->formatNumber($priceMultiplier),
					$this->formatNumber(1 + ($priceMultiplier / 100))
				);
			} elseif ($priceMultiplier > self::MULTIPLIER_WARNING_HIGH && $priceMultiplier <= self::MULTIPLIER_WARNING_VERY_HIGH) {
				$warnings[] = $this->sprintf(
					'Rate multiplier of %s is very high (rates increased by %s%%). Verify this is intentional',
					$this->formatNumber($priceMultiplier),
					$this->formatNumber(($priceMultiplier - 1) * 100)
				);
			}
		}

		if ($priceAdjustment !== null) {
			if ($priceAdjustment < 0 && $priceAdjustment >= self::PRICE_ERROR_MIN && $priceAdjustment < self::PRICE_WARNING_MIN) {
				$warnings[] = $this->sprintf(
					'Price adjustment of %s is a large negative value - this could result in negative shipping costs for low-cost carriers',
					$this->formatPrice($priceAdjustment)
				);
			} elseif ($priceAdjustment > self::PRICE_WARNING_MAX && $priceAdjustment < self::PRICE_ERROR_MAX) {
				$warnings[] = $this->sprintf(
					'Price adjustment of %s is unusually high - verify this is the intended handling fee',
					$this->formatPrice($priceAdjustment)
				);
			}
		}

		if ($priceMultiplier !== null && $priceMultiplier < 1 && $priceAdjustment !== null && $priceAdjustment < 0) {
			$warnings[] = $this->__(
				'Both reducing rates by multiplier AND subtracting fixed amount - this double reduction may result in very low or negative rates'
			);
		}

		return $warnings;
	}

	/**
	 * Build pass result details describing active adjustments
	 *
	 * @param float|null $priceMultiplier Rate multiplier value
	 * @param float|null $priceAdjustment Fixed price adjustment value
	 * @return array<int, string> List of detail messages
	 */
	protected function buildPassDetails(?float $priceMultiplier, ?float $priceAdjustment): array
	{
		$details = [];

		if ($priceMultiplier !== null) {
			if ($priceMultiplier > 1) {
				$details[] = $this->sprintf('Rates increased by %s%%', $this->formatNumber(($priceMultiplier - 1) * 100));
			} elseif ($priceMultiplier < 1) {
				$details[] = $this->sprintf('Rates reduced by %s%%', $this->formatNumber((1 - $priceMultiplier) * 100));
			}
		}

		if ($priceAdjustment !== null) {
			if ($priceAdjustment > 0) {
				$details[] = $this->sprintf('%s handling fee added', $this->formatPrice($priceAdjustment));
			} elseif ($priceAdjustment < 0) {
				$details[] = $this->sprintf('%s discount applied', $this->formatPrice(abs($priceAdjustment)));
			}
		}

		return $details;
	}
}
