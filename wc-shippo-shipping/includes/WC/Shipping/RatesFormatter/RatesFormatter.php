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

namespace OneTeamSoftware\WC\Shipping\RatesFormatter;

use OneTeamSoftware\Logger\LoggerInterface;

class RatesFormatter implements RatesFormatterInterface
{
	private LoggerInterface $logger;

	private bool $displayDeliveryTime;

	private bool $displayTrackingType;

	private int $addToDeliveryDays;

	private string $deliveryTimeDescriptionTemplate;

	private string $deliveryTimeDescriptionTemplateSingular;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
		$this->displayDeliveryTime = false;
		$this->displayTrackingType = false;
		$this->addToDeliveryDays = 0;
		$this->deliveryTimeDescriptionTemplate = '';
		$this->deliveryTimeDescriptionTemplateSingular = '';
	}

	/**
	 * sets display delivery time
	 *
	 * @param bool $displayDeliveryTime
	 * @return RatesFormatterInterface
	 */
	public function withDisplayDeliveryTime(bool $displayDeliveryTime): RatesFormatterInterface
	{
		$this->displayDeliveryTime = $displayDeliveryTime;

		return $this;
	}

	/**
	 * sets display tracking type
	 *
	 * @param bool $displayTrackingType
	 * @return RatesFormatterInterface
	 */
	public function withDisplayTrackingType(bool $displayTrackingType): RatesFormatterInterface
	{
		$this->displayTrackingType = $displayTrackingType;

		return $this;
	}

	/**
	 * sets add to delivery days
	 *
	 * @param int $addToDeliveryDays
	 * @return RatesFormatterInterface
	 */
	public function withAddToDeliveryDays(int $addToDeliveryDays): RatesFormatterInterface
	{
		$this->addToDeliveryDays = $addToDeliveryDays;

		return $this;
	}

	/**
	 * sets delivery time description template(s)
	 *
	 * @param string $deliveryTimeDescriptionTemplate         plural form (used for 0 or 2+ days)
	 * @param string $deliveryTimeDescriptionTemplateSingular singular form (used for exactly 1 day); falls back to the plural form when empty
	 * @return RatesFormatterInterface
	 */
	public function withDeliveryTimeDescriptionTemplate(
		string $deliveryTimeDescriptionTemplate,
		string $deliveryTimeDescriptionTemplateSingular = ''
	): RatesFormatterInterface {
		$this->deliveryTimeDescriptionTemplate = $deliveryTimeDescriptionTemplate;
		$this->deliveryTimeDescriptionTemplateSingular = $deliveryTimeDescriptionTemplateSingular;

		return $this;
	}

	/**
	 * returns formatted
	 *
	 * @param array $rates
	 * @return array
	 */
	public function format(array $rates): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'format, rates: %s', print_r($rates, true));

		$outRates = [];
		foreach ($rates as $rate) {
			$outRate = $this->formatRate($rate);
			if (false === empty($outRate)) {
				$outRates[$outRate['id']] = $outRate;
			}
		}

		$this->logger->debug(__FILE__, __LINE__, 'format, outRates: %s', print_r($outRates, true));

		return $outRates;
	}

	/**
	 * prepares rate
	 *
	 * @param array $rate
	 * @return array
	 */
	private function formatRate(array $rate): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'formatRate: %s', print_r($rate, true));

		if (
			false === isset($rate['service']) ||
			false === isset($rate['postage_description']) ||
			false === isset($rate['cost'])
		) {
			return [];
		}

		$label = $rate['postage_description'];

		$labelSuffix = $this->getDeliveryTimeDescription($rate);

		if ($this->displayTrackingType && false === empty($rate['tracking_type_description'])) {
			if (false === empty($labelSuffix)) {
				$labelSuffix .= ', ';
			}

			$labelSuffix .= $rate['tracking_type_description'];
		}

		if (false === empty($labelSuffix)) {
			$label .= ' (' . $labelSuffix . ')';
		}

		return [
			'id' => $rate['service'],
			'label' => $label,
			'cost' => $rate['cost']
		];
	}

	/**
	 * returns delivery time description for a given rate
	 *
	 * @param array $rate
	 * @return string
	 */
	private function getDeliveryTimeDescription(array $rate): string
	{
		if (false === $this->displayDeliveryTime) {
			return '';
		}

		$deliveryDays = $this->getDeliveryDays($rate);

		if (0 < $deliveryDays && false === empty($this->deliveryTimeDescriptionTemplate)) {
			$template = $this->deliveryTimeDescriptionTemplate;
			if (1 === $deliveryDays && false === empty($this->deliveryTimeDescriptionTemplateSingular)) {
				$template = $this->deliveryTimeDescriptionTemplateSingular;
			}

			return str_replace(
				'{delivery_days}',
				(string) $deliveryDays,
				$template
			);
		}

		if (isset($rate['delivery_time_description'])) {
			return $rate['delivery_time_description'];
		}

		return '';
	}

	/**
	 * returns delivery days from a given rate array
	 *
	 * @param array $rate
	 * @return int
	 */
	private function getDeliveryDays(array $rate): int
	{
		if (empty($rate['delivery_days'])) {
			return 0;
		}

		return intval($rate['delivery_days']) + $this->addToDeliveryDays;
	}
}
