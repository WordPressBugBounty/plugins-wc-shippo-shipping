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

class RefundShipment extends AbstractEndPoint
{
	/**
	 * @var ShipmentPayload
	 */
	private ShipmentPayload $shipmentPayload;

	/**
	 * @var array<string, bool>
	 */
	private array $refundedStatuses;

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

		$this->refundedStatuses = [
			'REFUNDED' => true,
		];
	}

	/**
	 * returns true when end point can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		$canUse = true;

		$status = $this->shipmentPayload->getStatus();

		if ($canUse && empty($status)) {
			$canUse = false;
		}

		if ($canUse && isset($this->refundedStatuses[$status])) {
			$canUse = false;
		}

		if ($canUse && empty($this->shipmentPayload->getShipmentId()->getTransactionId())) {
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
		return 'POST';
	}

	/**
	 * returns route to a given end point
	 *
	 * @return string
	 */
	public function getRoute(): string
	{
		return 'refunds';
	}

	/**
	 * returns post data (payload)
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		$data = [];
		$data['transaction'] = $this->shipmentPayload->getShipmentId()->getTransactionId();

		$this->logger->debug(__FILE__, __LINE__, 'getPostData: %s', print_r($data, true));

		return $data;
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

		if (
			isset($response['transaction'][0]) &&
			'Refund with this Transaction already exists.' === $response['transaction'][0]
		) {
			$response['status'] = 'SUCCESS';
		}

		if (empty($response['status'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Invalid response');
			return [];
		}

		$newResponse = [];

		if (in_array($response['status'], ['SUCCESS', 'QUEUED'], true)) {
			$status = 'REFUNDED';

			$newResponse['shipment']['id'] = $this->shipmentPayload->getShipmentId()->toString();
			$newResponse['shipment']['status'] = $status;
			$newResponse['shipment']['status_name'] = $this->types->getStatuses()->getValue($status);
		} else {
			$newResponse['messages'][] = __('Refund Rejected', $this->textDomain);
		}

		$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

		return $newResponse;
	}
}
