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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\ShipmentPayload;

class CreateShipment extends AbstractEndPoint
{
	/**
	 * @var GetRates
	 */
	private GetRates $getRatesEndPoint;

	/**
	 * @var GetShipment
	 */
	private GetShipment $getShipmentEndPoint;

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
		$this->getShipmentEndPoint = new GetShipment($textDomain, $types, $logger, $cache, $keyGenerator, $payload);
		$this->shipmentPayload = new ShipmentPayload($payload);
	}

	/**
	 * returns true when end point can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		return '' !== $this->shipmentPayload->getService();
	}

	/**
	 * returns HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string
	{
		return 'POST';
	}

	/**
	 * returns route to a given end point
	 *
	 * @return string
	 */
	public function getRoute(): string
	{
		return $this->getRatesEndPoint->getRoute();
	}

	/**
	 * returns post data (payload)
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		return $this->getRatesEndPoint->getPostData();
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

		$newResponse = $this->getShipmentEndPoint->getResponse($response);
		if (empty($newResponse['shipment'])) {
			return $newResponse;
		}

		if (empty($newResponse['shipment']['rate_id'])) {
			$newResponse = [];
			$newResponse['messages'][] = __('Rate has not been found', $this->textDomain);
		}

		$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

		return $newResponse;
	}
}
