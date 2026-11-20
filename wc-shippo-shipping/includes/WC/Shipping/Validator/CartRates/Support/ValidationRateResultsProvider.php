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

namespace OneTeamSoftware\WC\Shipping\Validator\CartRates\Support;

use Exception;
use OneTeamSoftware\WC\Shipping\Helper\CredentialFieldsHelper;
use OneTeamSoftware\WC\Shipping\Plugin;
use WC_Shipping_Zone;
use WC_Shipping_Zones;

/**
 * Shared validation query service for fetching and caching rate-test results.
 */
class ValidationRateResultsProvider
{
	private const CACHE_TTL = 3600;
	private const CACHE_VALUE_VALID = 'valid';

	private Plugin $plugin;
	private string $pluginId;

	/** @var callable */
	private $logger;

	/** @var callable */
	private $isTransientApiError;

	/** @var callable */
	private $isSandboxEnabled;

	/** @var callable */
	private $translate;

	/** @var callable */
	private $stringFormatter;

	/**
	 * @param Plugin   $plugin
	 * @param callable $logger              Logger callback
	 * @param callable $isTransientApiError Exception classifier callback
	 * @param callable $isSandboxEnabled    Sandbox state callback
	 * @param callable $translate           Translation callback
	 * @param callable $stringFormatter     sprintf-style formatter
	 */
	public function __construct(
		Plugin $plugin,
		callable $logger,
		callable $isTransientApiError,
		callable $isSandboxEnabled,
		callable $translate,
		callable $stringFormatter
	) {
		$this->plugin = $plugin;
		$this->pluginId = $plugin->getPluginId();
		$this->logger = $logger;
		$this->isTransientApiError = $isTransientApiError;
		$this->isSandboxEnabled = $isSandboxEnabled;
		$this->translate = $translate;
		$this->stringFormatter = $stringFormatter;
	}

	/**
	 * Return cached or live validation rate results.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, array<string, mixed>>
	 */
	public function getResults(array $settings): array
	{
		$results = $this->getCachedRateValidationResults($settings);
		if ($results !== null) {
			$this->log('debug', __LINE__, 'getResults: using cached rate validation results');
			return $results;
		}

		$destinations = $this->getTestDestinations($settings);
		$results = $this->testDestinations($destinations, $settings);
		$this->cacheRateValidationResults($settings, $results);

		return $results;
	}

	/**
	 * Collect credential values used to build the validation cache key.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, string>
	 */
	public function getCredentialValues(array $settings): array
	{
		$adapter = $this->plugin->getAdapter();
		if ($adapter === null) {
			return [];
		}

		$credentialKeys = array_keys(
			CredentialFieldsHelper::filterCredentialFields($adapter->getForm()->getFields(), true)
		);

		$values = [];
		foreach ($credentialKeys as $key) {
			$value = (string) ($settings[$key] ?? '');
			if ($value !== '') {
				$values[$key] = $value;
			}
		}

		return $values;
	}

	/**
	 * Build the shared credential validation cache key.
	 *
	 * @param array<string, string> $credValues
	 * @param bool                  $isSandbox
	 * @return string
	 */
	public function getCredentialValidationCacheKey(array $credValues, bool $isSandbox): string
	{
		$prefix = $isSandbox ? 'sandbox:' : 'live:';
		return $this->pluginId . '_api_valid_' . md5($prefix . (string) json_encode($credValues));
	}

	/**
	 * Resolve representative test destinations for validation.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, array<string, string>>
	 */
	public function getTestDestinations(array $settings): array
	{
		/** @var array<string, mixed> $origin */
		$origin = $settings['origin'] ?? [];
		$originCountry = (string) ($origin['country'] ?? 'US');
		$originState = (string) ($origin['state'] ?? '');

		$zoneContext = $this->resolveZoneContext($settings, $originCountry);
		if ($zoneContext['country'] !== '' || $zoneContext['id'] > 0) {
			$zoneDestinations = $this->getZoneTestDestinations($zoneContext, $originCountry, $originState);
			if (!empty($zoneDestinations)) {
				return $zoneDestinations;
			}
		}

		$destinations = ['Domestic' => $this->getTestAddress($originCountry, $originState)];
		foreach ($this->getTestAddresses($originState) as $country => $address) {
			if ($country !== $originCountry) {
				$destinations[$country] = $address;
			}
		}

		return $destinations;
	}

	/**
	 * Fetch rate results for every destination.
	 *
	 * @param array<string, array<string, string>> $destinations
	 * @param array<string, mixed>                 $settings
	 * @return array<string, array<string, mixed>>
	 */
	public function testDestinations(array $destinations, array $settings): array
	{
		$results = [];
		/** @var array<string, mixed> $origin */
		$origin = $settings['origin'] ?? [];
		$testParcel = $this->buildTestParcel($settings);

		if (empty($testParcel)) {
			return [];
		}

		foreach ($destinations as $name => $destination) {
			$testPackage = [
				'origin' => $origin,
				'destination' => $destination,
				'parcels' => [$testParcel],
				'dimension_unit' => $settings['dimension_unit'] ?? 'in',
				'weight_unit' => $settings['weight_unit'] ?? 'lb',
				'currency' => $settings['currency'] ?? 'USD',
			];

			try {
				$rates = $this->fetchRates($testPackage, $settings);
				$results[$name] = [
					'success' => !empty($rates),
					'rates' => $rates,
					'destination' => $destination,
					'error' => null,
					'transient' => false,
				];

				if (!empty($rates)) {
					$this->cacheSuccessfulCredentialValidation($settings);
				}
			} catch (Exception $e) {
				$isTransient = (bool) ($this->isTransientApiError)($e);
				$this->log(
					'debug',
					__LINE__,
					'Rate test failed for %s: %s (transient: %s)',
					$name,
					$e->getMessage(),
					$isTransient ? 'yes' : 'no'
				);
				$results[$name] = [
					'success' => false,
					'rates' => [],
					'destination' => $destination,
					'error' => $e->getMessage(),
					'transient' => $isTransient,
				];
			}
		}

		return $results;
	}

	/**
	 * Return cached validation results when the same credential/sandbox signature was already tested.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, array<string, mixed>>|null
	 */
	public function getCachedRateValidationResults(array $settings): ?array
	{
		$cached = get_transient($this->getRateValidationCacheKey($settings));
		return is_array($cached) ? $cached : null;
	}

	/**
	 * Cache reusable successful rate validation results.
	 *
	 * @param array<string, mixed>                $settings
	 * @param array<string, array<string, mixed>> $results
	 * @return void
	 */
	public function cacheRateValidationResults(array $settings, array $results): void
	{
		if (!$this->shouldCacheRateValidationResults($results)) {
			return;
		}

		set_transient($this->getRateValidationCacheKey($settings), $results, self::CACHE_TTL);
	}

	/**
	 * Build the validation cache key.
	 *
	 * @param array<string, mixed> $settings
	 * @return string
	 */
	public function getRateValidationCacheKey(array $settings): string
	{
		$credentials = $this->getCredentialValues($settings);
		$isSandbox = (bool) ($this->isSandboxEnabled)($settings);
		$suffix = $isSandbox ? '_sandbox' : '_live';

		return $this->pluginId . '_rate_validation_' . md5((string) wp_json_encode($credentials)) . $suffix;
	}

	/**
	 * Resolve current shipping zone context.
	 *
	 * @param array<string, mixed> $settings
	 * @param string               $originCountry
	 * @return array{id: int, country: string}
	 */
	private function resolveZoneContext(array $settings, string $originCountry): array
	{
		$zoneId = (int) ($settings['zone_id'] ?? 0);
		$zoneCountry = (string) ($settings['zone_destination_country'] ?? '');

		if ($zoneId <= 0) {
			$instanceId = $this->resolveZoneInstanceId();
			if ($instanceId > 0) {
				$zoneId = $this->resolveZoneIdByInstanceId($instanceId);
			}
		}

		if ($zoneCountry === '' && $zoneId > 0) {
			$zoneAddr = $this->getZoneAddress($zoneId);
			$zoneCountry = $zoneAddr['country'];
			if ($zoneCountry === '' && $zoneAddr['postcode'] !== '') {
				$zoneCountry = $originCountry;
			}
		}

		return ['id' => $zoneId, 'country' => $zoneCountry];
	}

	/**
	 * Build representative test destinations for a shipping zone.
	 *
	 * @param array{id: int, country: string} $zoneContext
	 * @param string                          $originCountry
	 * @param string                          $originState
	 * @return array<string, array<string, string>>
	 */
	private function getZoneTestDestinations(array $zoneContext, string $originCountry, string $originState): array
	{
		$zoneId = (int) ($zoneContext['id'] ?? 0);
		$zoneCountry = (string) ($zoneContext['country'] ?? '');
		$destinations = [];

		foreach ($this->getZoneLocations($zoneId) as $location) {
			$type = (string) ($location->type ?? '');
			$code = (string) ($location->code ?? '');

			if ($type === 'country' && $code !== '') {
				$this->addZoneDestination(
					$destinations,
					$this->sprintf('Zone %s', $code),
					$this->buildZoneTestAddress($code, $originState)
				);
				continue;
			}

			if ($type === 'state' && $code !== '') {
				$parts = explode(':', $code, 2);
				if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
					$this->addZoneDestination(
						$destinations,
						$this->sprintf('Zone %s-%s', $parts[0], $parts[1]),
						$this->buildZoneTestAddress($parts[0], $originState, $parts[1])
					);
				}
				continue;
			}

			if ($type === 'postcode' && $code !== '') {
				$postcode = rtrim($code, '*');
				if ($postcode !== '') {
					$country = $zoneCountry !== '' ? $zoneCountry : $originCountry;
					$this->addZoneDestination(
						$destinations,
						$this->sprintf('Zone %s %s', $country, $postcode),
						$this->buildZoneTestAddress($country, $originState, '', $postcode)
					);
				}
			}
		}

		if (empty($destinations) && $zoneCountry !== '') {
			$this->addZoneDestination(
				$destinations,
				$this->sprintf('Zone %s', $zoneCountry),
				$this->buildZoneTestAddress($zoneCountry, $originState)
			);
		}

		return $destinations;
	}

	/**
	 * @return int
	 */
	private function resolveZoneInstanceId(): int
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- resolving instance from request context
		$instanceId = absint(wp_unslash($_REQUEST['instance_id'] ?? 0));
		if ($instanceId > 0) {
			return $instanceId;
		}

		$settingsKey = sanitize_key(wp_unslash($_REQUEST['settingsKey'] ?? ''));
		if ($settingsKey === '') {
			return 0;
		}

		$pattern = '/^woocommerce_' . preg_quote($this->pluginId, '/') . '_(\d+)_settings$/';
		if (preg_match($pattern, $settingsKey, $matches) === 1) {
			return (int) ($matches[1] ?? 0);
		}

		return 0;
	}

	/**
	 * @param int $instanceId
	 * @return int
	 */
	private function resolveZoneIdByInstanceId(int $instanceId): int
	{
		if (!class_exists('WC_Shipping_Zones') || $instanceId <= 0) {
			return 0;
		}

		$method = WC_Shipping_Zones::get_shipping_method($instanceId);
		if (is_object($method) && isset($method->zone_id)) {
			return (int) $method->zone_id;
		}

		/** @var array<int, array<string, mixed>> $zones */
		$zones = WC_Shipping_Zones::get_zones();
		$zoneIds = [0];
		foreach ($zones as $zoneData) {
			$zoneIds[] = (int) ($zoneData['zone_id'] ?? 0);
		}

		foreach (array_unique($zoneIds) as $zoneId) {
			$zone = WC_Shipping_Zone::get_instance($zoneId);
			if ($zone === false) {
				continue;
			}

			foreach ($zone->get_shipping_methods() as $shippingMethod) {
				$shippingMethodInstanceId = (int) ($shippingMethod->instance_id ?? 0);
				if ($shippingMethodInstanceId === $instanceId) {
					return $zoneId;
				}
			}
		}

		return 0;
	}

	/**
	 * @param int $zoneId
	 * @return array<int, object{type: string, code: string}>
	 */
	private function getZoneLocations(int $zoneId): array
	{
		if (!class_exists('WC_Shipping_Zone') || $zoneId < 0) {
			return [];
		}

		/** @var WC_Shipping_Zone|false $zone */
		$zone = WC_Shipping_Zone::get_instance($zoneId);
		if ($zone === false) {
			return [];
		}

		/** @var array<int, object{type: string, code: string}> $locations */
		$locations = $zone->get_zone_locations();
		return $locations;
	}

	/**
	 * @param int $zoneId
	 * @return array{country: string, state: string, postcode: string}
	 */
	private function getZoneAddress(int $zoneId): array
	{
		$result = ['country' => '', 'state' => '', 'postcode' => ''];

		foreach ($this->getZoneLocations($zoneId) as $location) {
			$type = (string) ($location->type ?? '');
			$code = (string) ($location->code ?? '');

			if ($type === 'country' && $result['country'] === '' && $code !== '') {
				$result['country'] = $code;
			} elseif ($type === 'state' && $code !== '') {
				$parts = explode(':', $code, 2);
				if (count($parts) === 2 && $parts[0] !== '') {
					if ($result['country'] === '') {
						$result['country'] = $parts[0];
					}
					if ($result['state'] === '' && $parts[0] === $result['country']) {
						$result['state'] = $parts[1];
					}
				}
			} elseif ($type === 'postcode' && $result['postcode'] === '' && $code !== '') {
				$result['postcode'] = rtrim($code, '*');
			}
		}

		return $result;
	}

	/**
	 * @param string $country
	 * @param string $originState
	 * @param string $state
	 * @param string $postcode
	 * @return array<string, string>
	 */
	private function buildZoneTestAddress(string $country, string $originState, string $state = '', string $postcode = ''): array
	{
		$address = $this->getTestAddress($country, $originState);
		$address['country'] = $country;

		if ($state !== '') {
			$address['state'] = $state;
			$address['city'] = '';
			$address['address'] = '';
			if ($postcode === '') {
				$address['postcode'] = '';
			}
		}

		if ($postcode !== '') {
			$address['postcode'] = $postcode;
			$address['city'] = '';
			$address['address'] = '';
		}

		return $address;
	}

	/**
	 * @param array<string, array<string, string>> $destinations
	 * @param string                               $label
	 * @param array<string, string>                $address
	 * @return void
	 */
	private function addZoneDestination(array &$destinations, string $label, array $address): void
	{
		$uniqueLabel = $label;
		$suffix = 2;

		while (isset($destinations[$uniqueLabel])) {
			$uniqueLabel = $this->sprintf('%s #%d', $label, $suffix);
			$suffix++;
		}

		$destinations[$uniqueLabel] = $address;
	}

	/**
	 * @param string $country
	 * @param string $originState
	 * @param int    $zoneId
	 * @return array<string, string>
	 */
	private function getTestAddress(string $country, string $originState, int $zoneId = 0): array
	{
		$addresses = $this->getTestAddresses($originState);
		if (isset($addresses[$country])) {
			return $addresses[$country];
		}

		if ($zoneId > 0) {
			$zoneAddr = $this->getZoneAddress($zoneId);
			if ($zoneAddr['state'] !== '' || $zoneAddr['postcode'] !== '') {
				return [
					'name' => 'John Smith',
					'company' => '',
					'phone' => '',
					'email' => 'test@example.com',
					'country' => $country,
					'state' => $zoneAddr['state'],
					'city' => '',
					'postcode' => $zoneAddr['postcode'],
					'address' => '',
				];
			}
		}

		$orderAddress = $this->getTestAddressFromOrders($country);
		if ($orderAddress !== null) {
			return $orderAddress;
		}

		return [
			'name' => 'John Smith',
			'company' => '',
			'phone' => '',
			'email' => 'test@example.com',
			'country' => $country,
			'state' => '',
			'city' => '',
			'postcode' => '',
			'address' => '',
		];
	}

	/**
	 * @param string $country
	 * @return array<string, string>|null
	 */
	private function getTestAddressFromOrders(string $country): ?array
	{
		if (!function_exists('wc_get_orders')) {
			return null;
		}

		// No @var hint: WooCommerce's own stub types this precisely, and a hand
		// written array<int, object> both contradicts it and hides the real type
		// from every later line.
		$orders = wc_get_orders([
			'limit' => 1,
			'status' => ['wc-completed', 'wc-processing'],
			'shipping_country' => $country,
			'orderby' => 'date',
			'order' => 'DESC',
		]);

		if (empty($orders)) {
			return null;
		}

		$order = reset($orders);
		if (!is_object($order)) {
			return null;
		}

		$requiredMethods = [
			'get_shipping_first_name',
			'get_shipping_last_name',
			'get_shipping_company',
			'get_billing_phone',
			'get_billing_email',
			'get_shipping_country',
			'get_shipping_state',
			'get_shipping_city',
			'get_shipping_postcode',
			'get_shipping_address_1',
		];

		foreach ($requiredMethods as $method) {
			if (!is_callable([$order, $method])) {
				return null;
			}
		}

		$name = trim(
			(string) call_user_func([$order, 'get_shipping_first_name']) . ' ' . (string) call_user_func([$order, 'get_shipping_last_name'])
		);

		return [
			'name' => $name !== '' ? $name : 'John Smith',
			'company' => (string) call_user_func([$order, 'get_shipping_company']),
			'phone' => (string) call_user_func([$order, 'get_billing_phone']),
			'email' => (string) call_user_func([$order, 'get_billing_email']),
			'country' => (string) call_user_func([$order, 'get_shipping_country']),
			'state' => (string) call_user_func([$order, 'get_shipping_state']),
			'city' => (string) call_user_func([$order, 'get_shipping_city']),
			'postcode' => (string) call_user_func([$order, 'get_shipping_postcode']),
			'address' => (string) call_user_func([$order, 'get_shipping_address_1']),
		];
	}

	/**
	 * @param string $originState
	 * @return array<string, array<string, string>>
	 */
	private function getTestAddresses(string $originState): array
	{
		return [
			'US' => [
				'name' => 'John Smith',
				'company' => 'USPS',
				'phone' => '202-268-2000',
				'email' => 'test@example.com',
				'country' => 'US',
				'state' => $originState === 'CA' ? 'NY' : 'CA',
				'city' => $originState === 'CA' ? 'New York' : 'Beverly Hills',
				'postcode' => $originState === 'CA' ? '10001' : '90210',
				'address' => $originState === 'CA' ? '11 Penn Plaza' : '257 N Canon Dr',
			],
			'CA' => [
				'name' => 'John Smith',
				'company' => 'Canada Post',
				'phone' => '416-979-3033',
				'email' => 'test@example.com',
				'country' => 'CA',
				'state' => $originState === 'BC' ? 'ON' : 'BC',
				'city' => $originState === 'BC' ? 'Toronto' : 'Vancouver',
				'postcode' => $originState === 'BC' ? 'M5G 1Z8' : 'V6C 1E1',
				'address' => $originState === 'BC' ? '100 Queen Street West' : '200 Burrard Street',
			],
			'GB' => [
				'name' => 'John Smith',
				'company' => 'Royal Mail',
				'phone' => '020-7239-2570',
				'email' => 'test@example.com',
				'country' => 'GB',
				'state' => '',
				'city' => 'London',
				'postcode' => 'EC1A 1BB',
				'address' => '100 Victoria Embankment',
			],
			'AU' => [
				'name' => 'John Smith',
				'company' => 'Australia Post',
				'phone' => '03-9203-3000',
				'email' => 'test@example.com',
				'country' => 'AU',
				'state' => 'VIC',
				'city' => 'Melbourne',
				'postcode' => '3000',
				'address' => '111 Bourke Street',
			],
		];
	}

	/**
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	private function buildTestParcel(array $settings): array
	{
		/** @var array<mixed> $boxes */
		$boxes = $settings['boxes'] ?? [];

		/** @var array<string, mixed>|null $testBox */
		$testBox = null;
		foreach ($boxes as $box) {
			if (is_array($box) && filter_var($box['enabled'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
				$testBox = $box;
				break;
			}
		}

		if (empty($testBox)) {
			$length = (float) ($settings['defaultLength'] ?? 10);
			$width = (float) ($settings['defaultWidth'] ?? 10);
			$height = (float) ($settings['defaultHeight'] ?? 5);
			$weight = max((float) ($settings['defaultWeight'] ?? 0), (float) ($settings['minWeight'] ?? 0), 0.1);
		} else {
			$thickness = (float) ($testBox['thickness'] ?? 0);
			$length = max((float) ($testBox['length'] ?? 10) - (2 * $thickness), 1);
			$width = max((float) ($testBox['width'] ?? 10) - (2 * $thickness), 1);
			$height = max((float) ($testBox['height'] ?? 10) - (2 * $thickness), 1);
			$weight = max((float) ($testBox['weight'] ?? 0) + 1, 1);
		}

		/** @var array<string, mixed> $origin */
		$origin = $settings['origin'] ?? [];
		$originCountry = (string) ($origin['country'] ?? 'US');
		$currency = (string) ($settings['currency'] ?? 'USD');

		return [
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
					'origin_country' => $originCountry,
					'currency' => $currency,
					'tariff_number' => '6203.42',
					'manufacturer' => 'Test Manufacturer',
					'manufacturer_name' => 'Test Manufacturer Inc',
					'manufacturer_address1' => '123 Factory Street',
					'manufacturer_address2' => '',
					'manufacturer_city' => $origin['city'] ?? 'New York',
					'manufacturer_province_code' => $origin['state'] ?? 'NY',
					'manufacturer_postal_code' => $origin['postcode'] ?? '10001',
					'manufacturer_country_code' => $originCountry,
				],
			],
		];
	}

	/**
	 * @param array<string, mixed> $testPackage
	 * @param array<string, mixed> $settings
	 * @return array<int, array<string, mixed>>
	 */
	private function fetchRates(array $testPackage, array $settings): array
	{
		$adapter = $this->plugin->getAdapter();
		$shipmentBuilder = $this->plugin->getShipmentBuilder();

		if ($adapter === null || $shipmentBuilder === null) {
			return [];
		}

		$shipmentData = array_merge($settings, $testPackage);
		$shipment = $shipmentBuilder->build($shipmentData);
		if ($shipment === null) {
			return [];
		}

		/** @var array<string, mixed> $result */
		/** @phpstan-ignore-next-line PromiseInterface::wait() is incorrectly typed as void in the prefixed package stubs. */
		$result = $adapter->getRates($shipment)->wait();

		/** @var array<int, array<string, mixed>> $rates */
		$rates = $result['shipment']['rates'] ?? [];
		return $rates;
	}

	/**
	 * @param array<string, mixed> $settings
	 * @return void
	 */
	private function cacheSuccessfulCredentialValidation(array $settings): void
	{
		$credValues = $this->getCredentialValues($settings);
		if ($credValues === []) {
			return;
		}

		set_transient(
			$this->getCredentialValidationCacheKey($credValues, (bool) ($this->isSandboxEnabled)($settings)),
			self::CACHE_VALUE_VALID,
			self::CACHE_TTL
		);
	}

	/**
	 * @param array<string, array<string, mixed>> $results
	 * @return bool
	 */
	private function shouldCacheRateValidationResults(array $results): bool
	{
		foreach ($results as $result) {
			if (!empty($result['success'])) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string $level
	 * @param int    $line
	 * @param string $message
	 * @param mixed  ...$args
	 * @return void
	 */
	private function log(string $level, int $line, string $message, ...$args): void
	{
		($this->logger)($level, __FILE__, $line, $message, ...$args);
	}

	/**
	 * @param string $message
	 * @return string
	 */
	private function __(string $message): string
	{
		return ($this->translate)($message);
	}

	/**
	 * @param string $message
	 * @param mixed  ...$args
	 * @return string
	 */
	private function sprintf(string $message, ...$args): string
	{
		return ($this->stringFormatter)($message, ...$args);
	}
}
