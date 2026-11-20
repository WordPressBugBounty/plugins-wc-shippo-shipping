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

class GetTransaction extends AbstractEndPoint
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
		return false === empty($this->shipmentPayload->getShipmentId()->getTransactionId());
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
		return sprintf('transactions/%s', $this->shipmentPayload->getShipmentId()->getTransactionId());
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

		if (empty($response['object_id']) || empty($response['rate']) || empty($response['label_url'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Failed to purchase a label');

			$newResponse = [];
			if (isset($response['rate'][0]) && is_string($response['rate'][0])) {
				$newResponse['messages'][] = $response['rate'][0];
			}

			return $newResponse;
		}

		$shipment = [];

		$this->addShipmentIdPartsTo($shipment, $response);
		$this->addShippingLabelsTo($shipment, $response);
		$this->addFormsTo($shipment, $response);
		$this->addTrackingTo($shipment, $response);
		$this->addStatusTo($shipment, $response);
		$this->addOrderIdTo($shipment, $response);
		$this->addShipDateTo($shipment, $response);

		$newResponse = [
			'shipment' => $shipment,
		];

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
		$shipmentIdParts['rate_id'] = $response['rate'] ?? $shipmentIdParts['rate_id'];
		$shipmentIdParts['transaction_id'] = $response['object_id'] ?? $shipmentIdParts['transaction_id'];
		$shipmentIdParts['carrier_tracking_code'] = $response['tracking_number'] ?? $shipmentIdParts['carrier_tracking_code'];

		$shipment['id'] = (new StringBuilder(new Parts()))->build($shipmentIdParts);
		$shipment += $shipmentIdParts;
	}

	/**
	 * adds shipping labels from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addShippingLabelsTo(array &$shipment, array $response): void
	{
		if (empty($response['label_url'])) {
			return;
		}

		$url = $response['label_url'];

		$fileType = $this->getFileType($url);

		$shipment['postage_label'][$fileType] = [
			'document_type' => 'postage_label',
			'file_type' => $fileType,
			'url' => $url,
		];
	}

	/**
	 * adds forms from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addFormsTo(array &$shipment, array $response): void
	{
		if (empty($response['commercial_invoice_url'])) {
			return;
		}

		$url = $response['commercial_invoice_url'];

		$shipment['forms'][] = [
			'document_type' => 'commercial_invoice',
			'file_type' => $this->getFileType($url),
			'url' => $response['commercial_invoice_url'],
		];
	}

	/**
	 * adds tracking from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addTrackingTo(array &$shipment, array $response): void
	{
		if (false === empty($response['tracking_number'])) {
			$shipment['carrier_tracking_code'] = $response['tracking_number'];
		}

		if (false === empty($response['tracking_url_provider'])) {
			$shipment['tracking_url'] = $response['tracking_url_provider'];
		}
	}

	/**
	 * adds status from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addStatusTo(array &$shipment, array $response): void
	{
		if (empty($response['tracking_status'])) {
			return;
		}

		if ('REFUNDED' === $response['status'] ?? '') {
			$shipment['status'] = $response['status'];
		} elseif (is_array($response['tracking_status'])) {
			$shipment['status'] = $response['tracking_status']['status'];
		} else {
			$shipment['status'] = $response['tracking_status'];
		}

		$status = $shipment['status'];
		$shipment['status_name'] = $this->types->getStatuses()->getValue($status);
	}

	/**
	 * adds order ID from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addOrderIdTo(array &$shipment, array $response): void
	{
		$orderId = '';

		if (false === empty($response['metadata'])) {
			$orderId = trim(str_replace('Order', '', $response['metadata']));
		}

		if (false === empty($orderId)) {
			$shipment['order_id'] = $orderId;
		}
	}

	/**
	 * adds ship date from a response to a shipment
	 *
	 * @param array $shipment
	 * @param array $response
	 * @return void
	 */
	private function addShipDateTo(array &$shipment, array $response): void
	{
		$shipment['ship_date'] = $response['object_created'] ?? date('c');
	}

	/**
	 * returns lable file type
	 *
	 * @param string $url
	 * @return string
	 */
	private function getFileType(string $url): string
	{
		$fileType = 'pdf';
		if (preg_match('/\.([^\.\?]+)(\?|$)/', $url, $matches)) {
			$fileType = strtolower($matches[1]);
		}

		return $fileType;
	}
}
