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

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\AbstractEndPoint;
use OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId\ShipmentId;

class CreateManifest extends AbstractEndPoint
{
	/**
	 * returns true when end point can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		$canUse = true;
		$shipmentId = null;

		if (empty($this->payload->getShipmentIds())) {
			$canUse = false;
		}

		if ($canUse) {
			$shipmentId = new ShipmentId($this->payload->getShipmentIds()[0] ?? '');
		}

		if ($canUse && empty($shipmentId->getCarrier())) {
			$canUse = false;
		}

		if ($canUse && empty($shipmentId->getFromAddressId())) {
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
		return 'manifests';
	}

	/**
	 * returns post data (payload)
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		$shipmentId = new ShipmentId($this->payload->getShipmentIds()[0] ?? '');

		$data = [];
		$data['shipment_date'] = date('Y-m-d\TH:i:s\Z', strtotime($this->payload->getShipTimeStamp() ?? 'now'));
		$data['carrier_account'] = $shipmentId->getCarrierId();
		$data['address_from'] = $shipmentId->getFromAddressId();
		$data['transactions'] = $this->getTransactions($shipmentId->getCarrierId(), $shipmentId->getFromAddressId());
		$data['async'] = false;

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

		if (empty($response['object_id'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Invalid response');

			return [];
		}

		$newResponse = [];
		$newResponse['manifest'] = $this->getManifest($response);

		$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

		return $newResponse;
	}

	/**
	 * returns manifest from a given response
	 *
	 * @param array $response
	 * @return array
	 */
	private function getManifest(array $response): array
	{
		$manifest = [];
		$manifest['id'] = $response['object_id'];
		$manifest['ship_date'] = date('c', strtotime($response['shipment_date'] ?? 'now'));
		$manifest['shipment_ids'] = $this->payload->getShipmentIds();

		$this->addDocumentsTo($manifest, $response);

		return $manifest;
	}

	/**
	 * adds documents to manifest
	 *
	 * @param array $manifest
	 * @param array $response
	 * @return void
	 */
	private function addDocumentsTo(array &$manifest, array $response): void
	{
		if (empty($response['documents'][0])) {
			return;
		}

		$document = [];
		$document['document_type'] = 'manifest';
		$document['url'] = $response['documents'][0];
		$document['file_type'] = 'pdf';

		$manifest['documents']['pdf'] = $document;
	}

	/**
	 * returns a list of transactions
	 *
	 * @param string $carrierId
	 * @param string $fromAddressId
	 * @return array
	 */
	private function getTransactions(string $carrierId, string $fromAddressId): array
	{
		$shipmentIds = $this->payload->getShipmentIds();

		$transactions = [];
		foreach ($shipmentIds as $shipmentIdValue) {
			$shipmentId = new ShipmentId($shipmentIdValue);
			$transaction = $this->getTransactionFor($shipmentId, $carrierId, $fromAddressId);

			if (false === empty($transaction)) {
				$transactions[] = $transaction;
			}
		}

		return $transactions;
	}

	/**
	 * returns transaction for a given carrier and from address id
	 *
	 * @param ShipmentId $shipmentId
	 * @param string $carrierId
	 * @param string $fromAddressId
	 * @return string
	 */
	private function getTransactionFor(ShipmentId $shipmentId, string $carrierId, string $fromAddressId): string
	{
		if ($carrierId !== $shipmentId->getCarrierId()) {
			return '';
		}

		if ($fromAddressId !== $shipmentId->getFromAddressId()) {
			return '';
		}

		if (empty($shipmentId->getTransactionId())) {
			return '';
		}

		return $shipmentId->getTransactionId();
	}
}
