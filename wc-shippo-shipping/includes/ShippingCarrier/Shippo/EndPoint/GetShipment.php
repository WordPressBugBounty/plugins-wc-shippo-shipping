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

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\AbstractEndPoint;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId\StringBuilder;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId\Parts;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\ShipmentPayload;

class GetShipment extends AbstractEndPoint
{
	private const FIELD_ID = 'id';
	private const FIELD_OBJECT_ID = 'object_id';
	private const FIELD_RATES = 'rates';

	/**
	 * @var GetRates
	 */
	private GetRates $getRatesEndPoint;

	/**
	 * @var ShipmentPayload
	 */
	private ShipmentPayload $shipmentPayload;

	/**
	 * constructor
	 *
	 * @param string $textDomain
	 * @param TypesInterface $types
	 * @param LoggerInterface $logger
	 * @param CacheInterface $cache
	 * @param KeyGeneratorInterface $keyGenerator
	 * @param Payload $payload
	 */
	public function __construct(
		string $textDomain,
		TypesInterface $types,
		LoggerInterface $logger,
		CacheInterface $cache,
		KeyGeneratorInterface $keyGenerator,
		Payload $payload
	) {
		parent::__construct($textDomain, $types, $logger, $cache, $keyGenerator, $payload);

		$this->getRatesEndPoint = new GetRates($textDomain, $types, $logger, $cache, $keyGenerator, $payload);
		$this->shipmentPayload = new ShipmentPayload($payload);
	}

	/**
	 * returns true when end point can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		return '' !== $this->shipmentPayload->getShipmentId()->getShipmentId();
	}

	/**
	 * returns HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string
	{
		return 'GET';
	}

	/**
	 * returns route to a given end point
	 *
	 * @return string
	 */
	public function getRoute(): string
	{
		return sprintf('shipments/%s', $this->shipmentPayload->getShipmentId()->getShipmentId());
	}

	/**
	 * returns post data (payload)
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		return [];
	}

	/**
	 * converts response to internal format
	 *
	 * @param array $response
	 * @return array
	 */
	public function getResponse(array $response): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'getResponse: %s', print_r($response, true));

		$newResponse = $this->getRatesEndPoint->getResponse($response);
		if (empty($newResponse['shipment'])) {
			return $newResponse;
		}

		$shipment = &$newResponse['shipment'];
		$this->addShipmentIdPartsTo($shipment, $response);

		if (false === empty($response['extra']['reference_1'])) {
			$shipment['order_id'] = $response['extra']['reference_1'];
		}

		if (false === empty($response['extra']['reference_2'])) {
			$shipment['order_number'] = $response['extra']['reference_2'];
		}

		$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

		return $newResponse;
	}

	/**
	 * adds shipment ID from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addShipmentIdPartsTo(array &$shipment, array $response): void
	{
		$rate = $this->getSelectedRate($response[self::FIELD_RATES] ?? [], $shipment[self::FIELD_RATES]);

		$shipmentIdParts = $this->shipmentPayload->getShipmentId()->toArray();
		$shipmentIdParts['shipment_id'] = $response['object_id'];
		$shipmentIdParts['service'] = $rate['servicelevel']['token'] ?? $shipmentIdParts['service'];
		$shipmentIdParts['rate_id'] = $rate['object_id'] ?? $shipmentIdParts['rate_id'];
		$shipmentIdParts['carrier'] = $rate['provider'] ?? $shipmentIdParts['carrier'];
		$shipmentIdParts['carrier_id'] = $rate['carrier_account'] ?? $shipmentIdParts['carrier_id'];

		if (empty($response['extra']['is_return'])) {
			$shipmentIdParts['from_address_id'] = $response['address_from']['object_id'] ?? $shipmentIdParts['from_address_id'];
		} else {
			$shipmentIdParts['from_address_id'] = $response['address_to']['object_id'] ?? $shipmentIdParts['from_address_id'];
		}

		$shipment['id'] = (new StringBuilder(new Parts()))->build($shipmentIdParts);
		$shipment = array_merge($shipment, $shipmentIdParts);
	}

	/**
	 * returns selected rate
	 *
	 * @param array $rates
	 * @param array $shownRates
	 * @return array
	 */
	private function getSelectedRate(array $rates, array $shownRates): array
	{
		$rateId = $this->shipmentPayload->getShipmentId()->getRateId();
		// several rates can share a service, so select the one that has been shown for it
		$shownRateId = $shownRates[$this->shipmentPayload->getService()][self::FIELD_ID] ?? null;

		foreach ($rates as $rate) {
			if (($rate['object_id'] ?? '') === $rateId) {
				return $rate;
			}

			if (($rate[self::FIELD_OBJECT_ID] ?? '') === $shownRateId) {
				return $rate;
			}
		}

		return [];
	}
}
