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

class GetTracking extends AbstractEndPoint
{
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

		$this->shipmentPayload = new ShipmentPayload($payload);
	}

	/**
	 * returns true when end point can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		$canUse = true;

		$shipmentId = $this->shipmentPayload->getShipmentId();

		if (false === empty($shipmentId->getCarrier())) {
			$canUse = false;
		}

		if (false === empty($shipmentId->getCarrierTrackingCode())) {
			$canUse = false;
		}

		return $canUse;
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
		$shipmentId = $this->shipmentPayload->getShipmentId();

		return sprintf('track/%s/%s', strtolower($shipmentId->getCarrier()), $shipmentId->getCarrierTrackingCode());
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

		if (empty($response['tracking_history'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Tracking history has not been found');

			return [];
		}

		$shipment = [];

		$this->addShipmentIdPartsTo($shipment, $response);
		$this->addStatusTo($shipment, $response);
		$this->addTrackingEventsTo($shipment, $response);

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
		$shipmentIdParts['carrier'] = $response['carrier'] ?? $shipmentIdParts['carrier'];
		$shipmentIdParts['carrier_tracking_code'] = $response['tracking_number'] ?? $shipmentIdParts['carrier_tracking_code'];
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
	private function addStatusTo(array &$shipment, array $response): void
	{
		if (empty($response['tracking_status']['status'])) {
			return;
		}

		$trackingStatus = $response['tracking_status'];

		$shipment['status'] = $trackingStatus['status'];

		if (false === empty($trackingStatus['status_details'])) {
			$shipment['status_name'] = $trackingStatus['status_details'];
		} else {
			$shipment['status_name'] = $this->types->getStatuses()->getValue($shipment['status']);
		}
	}

	/**
	 * adds tracking events from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addTrackingEventsTo(array &$shipment, array $response): void
	{
		if (empty($response['tracking_history']) || false === is_array($response['tracking_history'])) {
			return;
		}

		foreach ($response['tracking_history'] as $event) {
			$trackingEvent = $this->getTrackingEvent($event);
			$shipment['ship_date'] = $trackingEvent['created_at'];
			$shipment['tracking_events'][] = $trackingEvent;
		}
	}

	/**
	 * builds event subtitle
	 *
	 * @param array $location
	 * @return string
	 */
	private function getEventSubtitle(array $location): string
	{
		$subtitle = '';
		foreach ($location as $val) {
			if (false === empty($subtitle)) {
				$subtitle .= ', ';
			}

			$subtitle .= $val;
		}

		return $subtitle;
	}

	/**
	 * prepares tracking event
	 *
	 * @param array $event
	 * @return array
	 */
	private function getTrackingEvent(array $event): array
	{
		$subtitle = $this->getEventSubtitle((array)($event['location'] ?? []));
		$status = $event['status'] ?? $this->types->getStatuses()->getDefaultKey();

		$trackingEvent = [
			'title' => $event['status_details'] ?? '',
			'subtitle' => $subtitle,
			'created_at' => $event['status_date'] ?? '',
			'status' => $status,
			'status_name' => $this->types->getStatuses()->getValue($status),
		];

		return $trackingEvent;
	}
}
