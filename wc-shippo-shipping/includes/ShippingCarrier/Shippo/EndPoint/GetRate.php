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

class GetRate extends AbstractEndPoint
{
	/**
	 * @var ShipmentPayload
	 */
	private ShipmentPayload $shipmentPayload;

	/**
	 * @var RateHandler
	 */
	private RateHandler $rateHandler;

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

		$this->shipmentPayload = new ShipmentPayload($payload);
		$this->rateHandler = new RateHandler($textDomain, $types, $this->shipmentPayload);
	}

	/**
	 * returns true when end point can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		return false === empty($this->shipmentPayload->getShipmentId()->getRateId());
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
		return sprintf('rates/%s', $this->shipmentPayload->getShipmentId()->getRateId());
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

		if (empty($response['object_id'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Rate has not been found');

			return [];
		}

		$shipment = [];

		$this->addShipmentIdPartsTo($shipment, $response);
		$this->addRatesTo($shipment, $response);

		$newResponse = [];
		if (false === empty($shipment)) {
			$newResponse['shipment'] = $shipment;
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
		$shipmentIdParts = $this->shipmentPayload->getShipmentId()->toArray();
		$shipmentIdParts['shipment_id'] = $response['shipment'] ?? $shipmentIdParts['shipment_id'];
		$shipmentIdParts['rate_id'] = $response['object_id'];
		$shipmentIdParts['carrier'] = $response['provider'] ?? $shipmentIdParts['carrier'];
		$shipmentIdParts['carrier_id'] = $response['carrier_account'] ?? $shipmentIdParts['carrier_id'];
		$shipmentIdParts['service'] = $response['servicelevel']['token'] ?? $shipmentIdParts['service'];
		$shipmentIdParts['transaction_id'] = $response['transaction'] ?? $shipmentIdParts['transaction_id'];

		$shipment['id'] = (new StringBuilder(new Parts()))->build($shipmentIdParts);
		$shipment += $shipmentIdParts;
	}

	/**
	 * adds shipping status from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addRatesTo(array &$shipment, array $response): void
	{
		$rate = $this->rateHandler->getRate($response);
		if (empty($rate)) {
			return;
		}

		$shipment['rates'] = [
			$rate['service'] => $rate,
		];
	}
}
