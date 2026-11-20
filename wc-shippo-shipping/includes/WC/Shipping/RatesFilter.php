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
use OneTeamSoftware\WC\Shipping\RateFilter\AddToRate;
use OneTeamSoftware\WC\Shipping\RateFilter\MaxNumberOfRates;
use OneTeamSoftware\WC\Shipping\RateFilter\MaxRateCost;
use OneTeamSoftware\WC\Shipping\RateFilter\MinRateCost;
use OneTeamSoftware\WC\Shipping\RateFilter\MultiplyRateBy;
use OneTeamSoftware\WC\Shipping\RateFilter\RateFilters;
use OneTeamSoftware\WC\Shipping\RateFilter\RatesFilterInterface;
use OneTeamSoftware\WC\Shipping\RateFilter\RatesFilters;

class RatesFilter implements RatesFilterInterface
{
	protected LoggerInterface $logger;

	protected ?RateFilters $rateFilters;

	protected ?RatesFilters $ratesFilters;

	/**
	 * @var string[]
	 */
	protected array $propertyNames;

	/**
	 * @var mixed[]
	 */
	protected array $settings;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
		$this->rateFilters = null;
		$this->ratesFilters = null;
		$this->settings = [];
		$this->initPropertyNames();
	}

	/**
	 * set settings
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		$this->ratesFilters = null;
		$this->rateFilters = null;

		foreach ($this->propertyNames as $propertyName) {
			if (isset($settings[$propertyName])) {
				$this->settings[$propertyName] = $settings[$propertyName];
			}
		}

		$this->logger->debug(__FILE__, __LINE__, 'setSettings: %s', print_r($this->settings, true));
	}

	/**
	 * filters a list of rates.
	 *
	 * @param array $rates
	 * @return array
	 */
	public function filter(array $rates): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'filter, before: %s', print_r($rates, true));

		$this->initRatesFilters();

		$rates = $this->ratesFilters->filter($rates);

		$this->logger->debug(__FILE__, __LINE__, 'filter, after: %s', print_r($rates, true));

		return $rates;
	}

	/**
	 * initializes rates filters
	 *
	 * @return void
	 */
	protected function initRatesFilters(): void
	{
		if (isset($this->ratesFilters)) {
			return;
		}

		$this->initRateFilters();

		$this->ratesFilters = new RatesFilters();
		$this->ratesFilters->add($this->rateFilters);

		if (
			false === empty($this->settings['maxShippingRates']) &&
			is_numeric($this->settings['maxShippingRates']) &&
			$this->settings['maxShippingRates'] > 0
		) {
			$this->ratesFilters->add(new MaxNumberOfRates($this->logger, intval($this->settings['maxShippingRates'])));
		}
	}

	/**
	 * initializes rate filters
	 *
	 * @return void
	 */
	protected function initRateFilters(): void
	{
		if (isset($this->rateFilters)) {
			return;
		}

		$this->rateFilters = new RateFilters();

		if (isset($this->settings['priceAdjustmentPercent']) && is_numeric($this->settings['priceAdjustmentPercent'])) {
			$this->rateFilters->add(new MultiplyRateBy($this->logger, '', floatval($this->settings['priceAdjustmentPercent'])));
		}

		if (isset($this->settings['priceAdjustment']) && is_numeric($this->settings['priceAdjustment'])) {
			$this->rateFilters->add(new AddToRate($this->logger, '', floatval($this->settings['priceAdjustment'])));
		}

		if (isset($this->settings['minRateCost']) && is_numeric($this->settings['minRateCost'])) {
			$this->rateFilters->add(new MinRateCost($this->logger, floatval($this->settings['minRateCost'])));
		}

		if (isset($this->settings['maxRateCost']) && is_numeric($this->settings['maxRateCost'])) {
			$this->rateFilters->add(new MaxRateCost($this->logger, floatval($this->settings['maxRateCost'])));
		}
	}

	/**
	 * initializes supportes property names
	 *
	 * @return void
	 */
	protected function initPropertyNames(): void
	{
		$this->propertyNames = [
			'minRateCost',
			'maxRateCost',
			'maxShippingRates',
			'priceAdjustmentPercent',
			'priceAdjustment',
		];
	}
}
