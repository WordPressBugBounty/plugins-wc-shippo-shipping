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

namespace OneTeamSoftware\ShippingCarrier\Shippo\EndPoint;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\ShipmentPayload;

class RateHandler
{
	/**
	 * @var string
	 */
	private string $textDomain;

	/**
	 * @var TypesInterface
	 */
	private TypesInterface $types;

	/**
	 * @var ShipmentPayload
	 */
	private ShipmentPayload $shipmentPayload;

	/**
	 * constructor
	 *
	 * @param string $textDomain
	 * @param TypesInterface $types
	 * @param ShipmentPayload $shipmentPayload
	 */
	public function __construct(string $textDomain, TypesInterface $types, ShipmentPayload $shipmentPayload)
	{
		$this->textDomain = $textDomain;
		$this->types = $types;
		$this->shipmentPayload = $shipmentPayload;
	}

	/**
	 * returns rate
	 *
	 * @param array $inRate
	 * @return array
	 */
	public function getRate(array $inRate): array
	{
		if (empty($inRate['object_id']) || empty($inRate['servicelevel']['token'])) {
			return [];
		}

		$serviceId = $inRate['servicelevel']['token'];

		$rate = [];
		$rate['id'] = $inRate['object_id'];
		$rate['service'] = $serviceId;
		$rate['carrier'] = $inRate['provider'];
		$rate['postage_description'] = $this->getServiceName($inRate);
		$rate['cost'] = $this->getRateCost($inRate);

		$this->addDeliveryDaysTo($inRate, $rate);

		return $rate;
	}

	/**
	 * returns service name
	 *
	 * @param array array $inRate
	 * @return string
	 */
	private function getServiceName(array $inRate): string
	{
		if (empty($inRate['provider']) || empty($inRate['servicelevel']['name'])) {
			return $this->types->getServices()->getValue($inRate['servicelevel']['token'] ?? '');
		}

		return sprintf('%s %s', $inRate['provider'], $inRate['servicelevel']['name']);
	}

	/**
	 * returns rate's cost in a requested currency
	 *
	 * @param array $inRate
	 * @return float
	 */
	private function getRateCost(array $inRate): float
	{
		$cost = 0;
		$currency = $this->shipmentPayload->getCurrency();

		if (($inRate['currency'] ?? '') === $currency) {
			$cost = floatval($inRate['amount']);
		} elseif (($inRate['currency_local'] ?? '') === $currency) {
			$cost = floatval($inRate['amount_local']);
		} elseif ($this->types->getCurrencies()->has($inRate['currency'] ?? '')) {
			$cost = floatval($inRate['amount']);
		} elseif ($this->types->getCurrencies()->has($inRate['currency_local'] ?? '')) {
			$cost = floatval($inRate['amount_local']);
		} else {
			$cost = floatval($inRate['amount']);
		}

		return $cost;
	}

	/**
	 * adds delivery days to rate
	 *
	 * @param array $inRate
	 * @param array $rate
	 * @return void
	 */
	private function addDeliveryDaysTo(array $inRate, array &$rate): void
	{
		$days = 0;
		if (false === empty($inRate['days'])) {
			$days = $inRate['days'];
		} elseif (false === empty($inRate['estimated_days'])) {
			$days = $inRate['estimated_days'];
		}

		if ($days > 0) {
			$rate['delivery_days'] = $days;
			$rate['delivery_time_description'] = sprintf(__('Estimated delivery in %d days', $this->textDomain), $days);
		} elseif (false === empty($inRate['duration_terms'])) {
			$rate['delivery_time_description'] = $inRate['duration_terms'];
		}
	}
}
