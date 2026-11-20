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

use OneTeamSoftware\WC\Shipping\Helper\CredentialFieldsHelper;
use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use Throwable;

/**
 * API credentials validator
 *
 * Validates that API credentials are properly configured
 * by exercising the adapter's validate endpoint with a
 * lightweight test shipment.
 */
class ApiCredentialsValidator extends AbstractValidator
{
	/**
	 * Validation result array key for validation errors.
	 */
	private const RESULT_ERRORS = 'errors';

	/**
	 * Cache TTL for successful credential validation (1 day)
	 *
	 * @var int
	 */
	private const VALIDATION_CACHE_TTL = 86400;

	/**
	 * Cache value indicating valid credentials
	 *
	 * @var string
	 */
	private const CACHE_VALUE_VALID = 'valid';

	protected string $id = 'api_credentials';
	protected string $name = 'API Settings';
	protected int $priority = 20;
	protected ?string $section = 'integration';
	protected ?string $resultSection = 'api_credentials';

	/**
	 * Validate API credentials configuration
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$isSandbox = $this->isSandboxEnabledForSettings($settings);

		$modeLabel = $isSandbox ? $this->__('Sandbox Mode') : $this->__('Live Mode');

		$cacheKey = $this->getCredentialsCacheKey($settings);
		if ($cacheKey === null) {
			return $this->fail(
				$this->__('API credentials required'),
				[$this->__('Enter your API credentials to enable shipping functionality.')],
				$this->__('Enter your API credentials in the API Settings section.')
			);
		}

		// Check if we have a cached successful validation for these credentials
		$cachedResult = get_transient($cacheKey);
		if ($cachedResult === self::CACHE_VALUE_VALID) {
			$this->logger->debug(__FILE__, __LINE__, 'validate: credentials valid (cached)');

			if ($isSandbox) {
				return $this->info(
					'',
					[
						$this->__('Using test mode - switch to Live Mode for production.'),
						$this->sprintf('<strong>%s</strong>', $this->__('Rates may be inaccurate in test mode.')),
					]
				);
			}

			return $this->pass($this->sprintf('API configured (%s)', $modeLabel));
		}

		// Validate API credentials through a test rate request
		try {
			$validationResult = $this->validateCredentials($settings);
		} catch (Throwable $exception) {
			$this->logger->debug(__FILE__, __LINE__, 'validateCredentials exception: %s', $exception->getMessage());

			if ($this->isTransientApiError($exception)) {
				$validationResult = [
					self::RESULT_TRANSIENT => true,
					self::RESULT_ERRORS => [$exception->getMessage()],
				];
			} else {
				$validationResult = [
					self::RESULT_TRANSIENT => false,
					self::RESULT_ERRORS => [$exception->getMessage()],
				];
			}
		}

		$isTransientError = !empty($validationResult[self::RESULT_TRANSIENT]);
		$validationErrors = $validationResult[self::RESULT_ERRORS] ?? [];

		if (!empty($validationErrors)) {
			// For transient errors, return a warning instead of a hard failure
			// so users can still save their settings during API instability
			if ($isTransientError) {
				$this->logger->debug(__FILE__, __LINE__, 'validate: transient API error, returning warning');
				return $this->warning(
					$this->__('API temporarily unavailable'),
					array_merge(
						$validationErrors,
						[$this->__('Settings can be saved. Credentials will be re-verified when the API recovers.')]
					)
				);
			}

			return $this->fail(
				$this->__('API credentials invalid'),
				$validationErrors,
				$this->__('Check your API credentials and try again.')
			);
		}

		// Cache successful validation to avoid redundant API calls
		set_transient($cacheKey, self::CACHE_VALUE_VALID, self::VALIDATION_CACHE_TTL);

		// Sandbox mode shows as info - functional but rates may differ from production
		if ($isSandbox) {
			return $this->info(
				'',
				[
					$this->__('Using test mode - switch to Live Mode for production.'),
					$this->sprintf('<strong>%s</strong>', $this->__('Rates may be inaccurate in test mode.')),
				]
			);
		}

		return $this->pass($this->sprintf('API configured (%s)', $modeLabel));
	}

	/**
	 * Generate a cache key based on API credentials
	 *
	 * Extracts credential fields from settings, verifies if any are provided,
	 * and returns a unique cache key based on their values and sandbox mode.
	 * Returns null if credentials are required but none have been provided.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return string|null Transient cache key or null if missing required credentials
	 */
	protected function getCredentialsCacheKey(array $settings): ?string
	{
		$credentialFields = $this->getCredentialFields();

		$credentials = [];

		foreach ($credentialFields as $key => $_field) {
			if (!empty($settings[$key])) {
				$credentials[$key] = (string) ($settings[$key] ?? '');
			}
		}

		// if no credentials then there is no point to cache it
		if (empty($credentials)) {
			return null;
		}

		$isSandbox = $this->isSandboxEnabledForSettings($settings);

		return $this->pluginId . '_api_valid_' . md5(($isSandbox ? 'sandbox:' : 'live:') . json_encode($credentials));
	}

	/**
	 * Discover API credential field names from the adapter's form definition
	 *
	 * Scans the carrier form for password-type fields. If none are found,
	 * returns all fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	protected function getCredentialFields(): array
	{
		$adapter = $this->plugin->getAdapter();
		if ($adapter === null) {
			return [];
		}

		return CredentialFieldsHelper::filterCredentialFields($adapter->getForm()->getFields(), true);
	}

	/**
	 * Validate API credentials via the adapter's validate endpoint
	 *
	 * Uses adapter->validate() with a test shipment to verify credentials.
	 * Different carriers implement validate differently, so this method
	 * treats any non-empty payload as proof that credentials are usable.
	 *
	 * Detects transient API errors (rate limits, timeouts, server errors) and
	 * marks them distinctly from actual credential failures so the caller can
	 * degrade gracefully.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array{transient: bool, errors: array<int, string>} Validation outcome
	 */
	protected function validateCredentials(array $settings): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'validateCredentials: testing API credentials via validate endpoint');

		$adapter = $this->plugin->getAdapter();
		$shipmentBuilder = $this->plugin->getShipmentBuilder();

		if ($adapter === null || $shipmentBuilder === null) {
			return [
				self::RESULT_TRANSIENT => false,
				self::RESULT_ERRORS => [$this->__('Adapter not initialized')],
			];
		}

		// Reinitialize adapter with current settings so it uses the latest
		// API credentials, not the ones from plugin load time
		$adapter->init($settings)->wait();

		// Build a minimal test shipment (uses defaults when origin isn't configured)
		$testShipmentData = $this->buildTestShipmentData($settings);

		$shipment = $shipmentBuilder->build($testShipmentData);
		if (empty($shipment)) {
			$this->logger->debug(__FILE__, __LINE__, 'validateCredentials: shipment builder returned empty');
			return [
				self::RESULT_TRANSIENT => false,
				self::RESULT_ERRORS => [$this->__('Unable to build test shipment for credential validation.')],
			];
		}

			// Use the validate endpoint for a lightweight credential check.
			$response = null;
			$adapter->validate($shipment)->then(function ($result) use (&$response): void {
				$response = $result;
			})->wait();

		// Check if the response indicates a transient API error
		if (is_array($response) && $this->isTransientApiResponse($response)) {
			$this->logger->debug(__FILE__, __LINE__, 'validateCredentials: transient API error detected in response');
			$messages = $this->getApiResponseMessages($response);
			if (empty($messages)) {
				$messages[] = $this->__('The carrier API is temporarily unavailable.');
			}

			return [
				self::RESULT_TRANSIENT => true,
				self::RESULT_ERRORS => $messages,
			];
		}

		// If the response contains any non-empty data besides error messages,
		// the API is reachable and credentials are valid. Different carriers
		// return different structures (rates, carriers, etc.), so we check
		// generically: filter out transport metadata and see if anything remains.
			$responseData = array_filter((array) ($response ?? []), function ($value, $key) {
				return !in_array($key, ['messages', 'code'], true) && !empty($value);
			}, ARRAY_FILTER_USE_BOTH);

		if (!empty($responseData)) {
			$this->logger->debug(__FILE__, __LINE__, 'validateCredentials: response has data, credentials valid');
			return [
				self::RESULT_TRANSIENT => false,
				self::RESULT_ERRORS => [],
			];
		}

		// Allow plugins to add custom credential validation via filter
		$errors = apply_filters(
			$this->pluginId . '_validate_api_credentials',
			[],
			$settings,
			$adapter
		);

		if (empty($errors)) {
			$errors = $this->getApiResponseMessages((array) $response);
		}

		if (empty($errors)) {
			$this->logger->debug(__FILE__, __LINE__, 'validateCredentials: no rates and no messages, credentials likely invalid');
			$errors[] = $this->__('API returned an empty response. Please verify your API credentials.');
		}

		return [
			self::RESULT_TRANSIENT => false,
			self::RESULT_ERRORS => array_values(array_unique($errors)),
		];
	}

	/**
	 * Build minimal test shipment data for credential validation
	 *
	 * Always returns valid shipment data by using default US origin
	 * when origin isn't configured yet. The goal is to reach the API
	 * to verify credentials — address accuracy doesn't matter here.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return array<string, mixed> Shipment data
	 */
	protected function buildTestShipmentData(array $settings): array
	{
		$origin = $settings['origin'] ?? [];

		// Use default US origin when origin isn't configured yet.
		// The goal is to reach the API to verify credentials — address accuracy doesn't matter.
		if (empty($origin['country']) || empty($origin['postcode'])) {
			$origin = [
				'name' => 'Test Sender',
				'company' => '',
				'phone' => '555-555-5555',
				'email' => 'test@example.com',
				'country' => 'US',
				'state' => 'CA',
				'city' => 'San Francisco',
				'postcode' => '94105',
				'address' => '123 Test Street',
			];
		}

		// Get first enabled box or use default dimensions
		$boxes = $settings['boxes'] ?? [];
		$testBox = null;
		foreach ($boxes as $box) {
			if (filter_var($box['enabled'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
				$testBox = $box;
				break;
			}
		}

		// Use box dimensions or defaults
		$length = (float)($testBox['length'] ?? 10);
		$width = (float)($testBox['width'] ?? 10);
		$height = (float)($testBox['height'] ?? 10);
		$weight = max((float)($testBox['weight'] ?? 0) + 1, 1);

		// Build domestic test destination (same country, different postal code)
		$destination = $this->getTestDestination($origin['country'] ?? 'US', $origin['state'] ?? '');

		$testParcel = [
			'length' => $length,
			'width' => $width,
			'height' => $height,
			'weight' => $weight,
			'type' => 'parcel',
			'items' => [
				[
					'id' => 1,
					'name' => 'Test Product',
					'sku' => 'TEST-001',
					'description' => 'Test Product',
					'quantity' => 1,
					'value' => 10,
					'weight' => $weight,
					'length' => $length,
					'width' => $width,
					'height' => $height,
					'origin_country' => $origin['country'] ?? 'US',
					'currency' => $settings['currency'] ?? 'USD',
				],
			],
		];

		return array_merge($settings, [
			'origin' => $origin,
			'destination' => $destination,
			'parcels' => [$testParcel],
			'dimension_unit' => $settings['dimension_unit'] ?? 'in',
			'weight_unit' => $settings['weight_unit'] ?? 'lb',
			'currency' => $settings['currency'] ?? 'USD',
		]);
	}

	/**
	 * Get a test destination for the given country
	 *
	 * @param string $country     Country code
	 * @param string $originState Origin state to avoid (for domestic tests)
	 * @return array<string, string> Destination address
	 */
	protected function getTestDestination(string $country, string $originState = ''): array
	{
		$destinations = [
			'US' => [
				'name' => 'Test Recipient',
				'company' => '',
				'phone' => '555-555-5555',
				'email' => 'test@example.com',
				'country' => 'US',
				'state' => $originState === 'CA' ? 'NY' : 'CA',
				'city' => $originState === 'CA' ? 'New York' : 'Los Angeles',
				'postcode' => $originState === 'CA' ? '10001' : '90001',
				'address' => '123 Test Street',
			],
			'CA' => [
				'name' => 'Test Recipient',
				'company' => '',
				'phone' => '555-555-5555',
				'email' => 'test@example.com',
				'country' => 'CA',
				'state' => $originState === 'BC' ? 'ON' : 'BC',
				'city' => $originState === 'BC' ? 'Toronto' : 'Vancouver',
				'postcode' => $originState === 'BC' ? 'M5G 1Z8' : 'V6C 1E1',
				'address' => '123 Test Street',
			],
			'GB' => [
				'name' => 'Test Recipient',
				'company' => '',
				'phone' => '020-1234-5678',
				'email' => 'test@example.com',
				'country' => 'GB',
				'state' => '',
				'city' => 'London',
				'postcode' => 'SW1A 1AA',
				'address' => '123 Test Street',
			],
			'AU' => [
				'name' => 'Test Recipient',
				'company' => '',
				'phone' => '03-1234-5678',
				'email' => 'test@example.com',
				'country' => 'AU',
				'state' => 'VIC',
				'city' => 'Melbourne',
				'postcode' => '3000',
				'address' => '123 Test Street',
			],
		];

		return $destinations[$country] ?? $destinations['US'];
	}
}
