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

namespace OneTeamSoftware\WC\Shipping;

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\AdapterInterface;
use OneTeamSoftware\WC\Shipping\Builder\ShipmentBuilder;

class ApiRatesFinder extends AbstractRatesFinder
{
	protected AdapterInterface $adapter;

	protected ShipmentBuilder $shipmentBuilder;

	protected ?string $mediaMail;

	protected bool $displayDeliveryTime;

	protected bool $displayTrackingType;

	protected bool $requireCompanyName;

	protected bool $requireCountry;

	protected bool $requireCity;

	protected bool $requirePostalCode;

	protected bool $requireAddress;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param AdapterInterface $adapter
	 * @param ShipmentBuilder $shipmentBuilder
	 * @param LoggerInterface $logger
	 * @param array $settings
	 */
	public function __construct(
		string $id,
		AdapterInterface $adapter,
		ShipmentBuilder $shipmentBuilder,
		LoggerInterface $logger,
		array $settings = []
	) {
		$this->adapter = $adapter;
		$this->shipmentBuilder = $shipmentBuilder;
		$this->mediaMail = null;
		$this->displayDeliveryTime = false;
		$this->displayTrackingType = false;
		$this->requireCompanyName = false;
		$this->requireCountry = false;
		$this->requireCity = false;
		$this->requirePostalCode = false;
		$this->requireAddress = false;

		parent::__construct($id, $logger, $settings);
	}

	/**
	 * sets settings
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		parent::setSettings($settings);
	}

	/**
	 * finds shipping rates for a given package
	 *
	 * @param array $package
	 * @return array
	 */
	public function findShippingRates(array $package): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'findShippingRates');

		if ($this->requireCountry && empty($package['destination']['country'])) {
			$this->error = __('Destination country is required', $this->id);
			$this->logger->debug(__FILE__, __LINE__, 'Destination country is required');

			return [];
		}

		if ($this->requireCity && empty($package['destination']['city'])) {
			$this->error = __('Destination city is required', $this->id);
			$this->logger->debug(__FILE__, __LINE__, 'Destination city is required');

			return [];
		}

		if ($this->requirePostalCode && empty($package['destination']['postcode'])) {
			$this->error = __('Destination postal code is required', $this->id);
			$this->logger->debug(__FILE__, __LINE__, 'Destination postal code is required');

			return [];
		}

		if ($this->requireAddress && empty($package['destination']['address'])) {
			$this->error = __('Destination address is required', $this->id);
			$this->logger->debug(__FILE__, __LINE__, 'Destination address is required');

			return [];
		}

		if (empty($package['weight'])) {
			$this->error = __('Parcel weight must be larger than 0', $this->id);
			$this->logger->debug(__FILE__, __LINE__, 'Parcel weight must be larger than 0');

			return [];
		}

		if ($this->requireCompanyName && empty($package['destination']['company'])) {
			$package['destination']['company'] = __('Company Name Is Missing', $this->id);
			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, "Company name is required but missing, so add fake company name, so we can get rates");
		}

		$mediaMail = isset($package['mediaMail']) ? $package['mediaMail'] : $this->mediaMail;

		if (false === empty($mediaMail) && $mediaMail === 'only') {
			$package['mediaMail'] = $mediaMail;
		} else {
			$package['mediaMail'] = false;
		}

		$rates = $this->getPackageShippingRates($package);

		if (false === empty($mediaMail) && $mediaMail === 'include') {
			$package['mediaMail'] = $mediaMail;

			$mediaRates = $this->getPackageShippingRates($package);
			if (false === empty($mediaRates)) {
				$rates = array_replace_recursive($mediaRates, $rates);
			}
		}

		return $rates;
	}

	/**
	 * returns shipping rates for a given package
	 *
	 * @param array $package
	 * @return array
	 */
	private function getPackageShippingRates(array $package): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'getPackageShippingRates: %s', print_r($package, true));

		$this->error = null;
		$this->validationErrors = [];

		$shipment = $this->shipmentBuilder->build(array_merge($this->settings, $package));
		$result = $this->adapter->getRates($shipment)->wait();

		if (false === empty($result['validation_errors'])) {
			$this->validationErrors = $result['validation_errors'];
		}

		if (false === empty($result['messages']) && is_array($result['messages'])) {
			$this->error = current($result['messages']);
		}
		if (!isset($result['shipment']['rates'])) {
			$this->logger->debug(__FILE__, __LINE__, 'No rates have been found');

			return [];
		}

		$rates = $result['shipment']['rates'] ?? [];

		$this->logger->debug(__FILE__, __LINE__, 'rates: %s', print_r($rates, true));

		return $rates;
	}
}
