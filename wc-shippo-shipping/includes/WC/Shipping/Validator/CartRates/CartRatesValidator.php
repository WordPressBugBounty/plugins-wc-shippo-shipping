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

namespace OneTeamSoftware\WC\Shipping\Validator\CartRates;

use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WC\Shipping\Validator\CartRates\Support\ValidationRateResultsProvider;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use Throwable;

/**
 * Base cart-rates validator.
 *
 * Owns the shared rate-testing prerequisites and the base interpretation of
 * returned validation rate results: do rates come back at all.
 */
class CartRatesValidator extends AbstractValidator
{
	protected string $id = 'rates_working';
	protected string $name = 'Cart Rates';
	protected int $priority = 70;
	protected ?string $section = 'displaySettings';
	protected ?string $resultSection = 'cart_rates';

	private ?ValidationRateResultsProvider $rateResultsProvider = null;

	/**
	 * Validate carrier rates end-to-end.
	 *
	 * @param array<string, mixed> $settings
	 * @return ValidationResult
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$prerequisiteResult = $this->checkPrerequisites($settings);
		if ($prerequisiteResult !== null) {
			return $prerequisiteResult;
		}

		return $this->buildResult($this->getRateValidationResults($settings), $settings);
	}

	/**
	 * Check prerequisites for rate testing.
	 *
	 * @param array<string, mixed> $settings
	 * @return ValidationResult|null
	 */
	protected function checkPrerequisites(array $settings): ?ValidationResult
	{
		$issues = [];

		if ($this->getCredentialValues($settings) === []) {
			$issues[] = $this->__('API credentials not configured');
		}

		/** @var array<string, mixed> $origin */
		$origin = $settings['origin'] ?? [];
		if ($this->requiresOriginAddress() && (empty($origin['country']) || empty($origin['postcode']))) {
			$issues[] = $this->__('Origin address not complete');
		}

		if (!empty($issues)) {
			return $this->warning($this->__('Rate testing prerequisites not met'), $issues);
		}

		return null;
	}

	/**
	 * Return cached or freshly queried validation rate results.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, array<string, mixed>>
	 */
	protected function getRateValidationResults(array $settings): array
	{
		return $this->getRateResultsProvider()->getResults($settings);
	}

	/**
	 * Return cached validation rate results when available.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, array<string, mixed>>|null
	 */
	protected function getCachedRateValidationResults(array $settings): ?array
	{
		return $this->getRateResultsProvider()->getCachedRateValidationResults($settings);
	}

	/**
	 * Cache rate validation results.
	 *
	 * @param array<string, mixed>                $settings
	 * @param array<string, array<string, mixed>> $results
	 * @return void
	 */
	protected function cacheRateValidationResults(array $settings, array $results): void
	{
		$this->getRateResultsProvider()->cacheRateValidationResults($settings, $results);
	}

	/**
	 * Get resolved test destinations.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, array<string, string>>
	 */
	protected function getTestDestinations(array $settings): array
	{
		return $this->getRateResultsProvider()->getTestDestinations($settings);
	}

	/**
	 * Test the given destinations and return normalized results.
	 *
	 * @param array<string, array<string, string>> $destinations
	 * @param array<string, mixed>                 $settings
	 * @return array<string, array<string, mixed>>
	 */
	protected function testDestinations(array $destinations, array $settings): array
	{
		return $this->getRateResultsProvider()->testDestinations($destinations, $settings);
	}

	/**
	 * Collect credential field values used by validation caching.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, string>
	 */
	protected function getCredentialValues(array $settings): array
	{
		return $this->getRateResultsProvider()->getCredentialValues($settings);
	}

	/**
	 * Build validation result from test results.
	 *
	 * @param array<string, array<string, mixed>> $results
	 * @param array<string, mixed>                $settings
	 * @return ValidationResult
	 */
	protected function buildResult(array $results, array $settings): ValidationResult
	{
		if (empty($results)) {
			$issues = $this->requiresOriginAddress()
				? [$this->__('Please ensure origin address is properly configured')]
				: [$this->__('Please ensure rate test configuration is complete')];

			return $this->warning(
				$this->__('Could not test rate calculation'),
				$issues
			);
		}

		/** @var array<string, mixed> $origin */
		$origin = $settings['origin'] ?? [];
		$originCountry = (string) ($origin['country'] ?? 'US');

		$successCount = 0;
		$totalRates = 0;
		$failedMessages = [];
		$transientFailureCount = 0;
		$failureCount = 0;

		foreach ($results as $result) {
			$processed = $this->processRouteResult($result, $originCountry);
			if ($processed['success']) {
				$successCount++;
				$totalRates += $processed['rateCount'];
				continue;
			}

			$failureCount++;
			$failedMessages[] = $processed['message'];
			if (!empty($result[self::RESULT_TRANSIENT])) {
				$transientFailureCount++;
			}
		}

		$totalDestinations = count($results);
		if ($successCount === 0) {
			if ($transientFailureCount > 0 && $transientFailureCount === $failureCount) {
				$this->logger->debug(__FILE__, __LINE__, 'buildResult: all failures are transient, returning warning');
				return $this->warning(
					$this->__('API temporarily unavailable — rate testing skipped'),
					array_merge($failedMessages, [$this->__('Settings can be saved. Rates will be re-tested when the API recovers.')])
				);
			}

			return $this->fail($this->__('No rates returned for any test destination'), $failedMessages);
		}

		$message = $this->sprintf(
			'Rates working: %d/%d routes, %d rate(s) total',
			$successCount,
			$totalDestinations,
			$totalRates
		);

		if ($successCount < $totalDestinations) {
			return $this->warning($message, $failedMessages);
		}

		return $this->pass($message);
	}

	/**
	 * Check whether cart-rate validation depends on a configured origin address.
	 *
	 * @return bool
	 */
	protected function requiresOriginAddress(): bool
	{
		$adapter = $this->plugin->getAdapter();

		return $adapter !== null && $adapter->getFeatures()->hasOriginFeature();
	}

	/**
	 * Process a single route result for display.
	 *
	 * @param array<string, mixed> $result
	 * @param string               $originCountry
	 * @return array{success: bool, rateCount: int, message: string}
	 */
	protected function processRouteResult(array $result, string $originCountry): array
	{
		/** @var array<string, string> $destination */
		$destination = $result[self::RESULT_DESTINATION] ?? [];
		$destCountry = (string) ($destination['country'] ?? '');
		$destState = (string) ($destination['state'] ?? '');
		$destPostcode = (string) ($destination['postcode'] ?? '');
		$routeParts = array_filter([$destCountry, $destState, $destPostcode], static fn(string $value): bool => $value !== '');
		$routeLabel = sprintf('%s → %s', $originCountry, implode(' / ', $routeParts));

		/** @var bool $success */
		$success = $result[self::RESULT_SUCCESS] ?? false;
		/** @var array<int, array<string, mixed>> $rates */
		$rates = $result[self::RESULT_RATES] ?? [];

		if ($success && !empty($rates)) {
			return [
				'success' => true,
				'rateCount' => count($rates),
				'message' => sprintf('✓ %s: %d rate(s)', $routeLabel, count($rates)),
			];
		}

		$errorMsg = (string) ($result[self::RESULT_ERROR] ?? $this->__('No carrier rates returned - services may not cover this route'));
		return [
			'success' => false,
			'rateCount' => 0,
			'message' => sprintf('✗ %s: %s', $routeLabel, $errorMsg),
		];
	}

	/**
	 * Lazy-load the shared validation rate-results provider.
	 *
	 * @return ValidationRateResultsProvider
	 */
	protected function getRateResultsProvider(): ValidationRateResultsProvider
	{
		if ($this->rateResultsProvider === null) {
			$this->rateResultsProvider = new ValidationRateResultsProvider(
				$this->plugin,
				function (string $level, string $file, int $line, string $message, ...$args): void {
					$this->logger->log($level, $file, $line, $message, ...$args);
				},
				fn(Throwable $e): bool => $this->isTransientApiError($e),
				fn(array $providerSettings): bool => $this->isSandboxEnabledForSettings($providerSettings),
				fn(string $message): string => $this->__($message),
				fn(string $message, ...$args): string => $this->sprintf($message, ...$args)
			);
		}

		return $this->rateResultsProvider;
	}
}
