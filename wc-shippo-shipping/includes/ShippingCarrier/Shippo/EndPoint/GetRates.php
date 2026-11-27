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

class GetRates extends AbstractEndPoint
{
	private const FIELD_OBJECT_ID = 'object_id';
	private const FIELD_SERVICE_LEVEL = 'servicelevel';
	private const FIELD_ADDRESS_RETURN = 'address_return';
	private const FIELD_TERMS = 'terms';
	private const FIELD_TEMPLATE = 'template';
	private const TERMS_ONE_RATE = 'ONERATE';
	private const FEDEX_TEMPLATE_PREFIX = 'FedEx_';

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
		return true;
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
		return 'shipments';
	}

	/**
	 * returns post data (payload)
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		$data = [];
		$data['shipment_date'] = $this->shipmentPayload->getShipTimeStamp();
		$data['mode'] = $this->shipmentPayload->getMode();
		$data['extra'] = $this->shipmentPayload->getExtra();
		$data['metadata'] = $this->shipmentPayload->getMetaData();

		$addressFrom = $this->shipmentPayload->getAddressFrom();
		$data['address_from'] = $addressFrom;

		$addressTo = $this->shipmentPayload->getAddressTo();
		$data['address_to'] = $addressTo;

		$data[self::FIELD_ADDRESS_RETURN] = $this->shipmentPayload->getAddressReturn();

		$data['parcels'] = $this->shipmentPayload->getParcels();
		$data['customs_declaration'] = $this->shipmentPayload->getCustomsDeclaration();

		$data = array_filter($data);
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

		$newResponse = ['shipment' => []];
		$shipment = &$newResponse['shipment'];

		$this->addShipmentIdPartsTo($shipment, $response);
		$shipment['ship_date'] = $response['shipment_date'] ?? $this->shipmentPayload->getShipTimeStamp();
		$shipment['rates'] = $this->getRates($response['rates'] ?? []);

		$this->addValidationErrorsTo($newResponse, $response);

		$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

		return $newResponse;
	}

	/**
	 * adds validation errors to response
	 *
	 * @param array $newResponse
	 * @param array $response
	 * @return void
	 */
	private function addValidationErrorsTo(array &$newResponse, array $response): void
	{
		if (false === empty($response['address_from'])) {
			$validationErrors = $this->getValidationErrors($response['address_from']);
			if (false === empty($validationErrors)) {
				$newResponse['validation_errors']['origin'] = $validationErrors;
			}
		}

		if (false === empty($response['address_to'])) {
			$validationErrors = $this->getValidationErrors($response['address_to']);
			if (false === empty($validationErrors)) {
				$newResponse['validation_errors']['destination'] = $validationErrors;
			}
		}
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
		$shipmentIdParts['shipment_id'] = $response['object_id'];

		if (empty($response['extra']['is_return'])) {
			$shipmentIdParts['from_address_id'] = $response['address_from']['object_id'] ?? '';
		} else {
			$shipmentIdParts['from_address_id'] = $response['address_to']['object_id'] ?? '';
		}

		$shipment['id'] = (new StringBuilder(new Parts()))->build($shipmentIdParts);
		$shipment += $shipmentIdParts;
	}

	/**
	 * returns processed rates
	 *
	 * @param array $inRates
	 * @return array
	 */
	private function getRates(array $inRates): array
	{
		$rates = [];

		foreach ($inRates as $inRate) {
			if ($this->isOneRateForAnotherPackaging($inRate)) {
				continue;
			}

			$rate = $this->rateHandler->getRate($inRate);
			if (false === empty($rate)) {
				$service = $rate['service'];
				// skip rate if it is already in the list and it is not cheaper
				if (isset($rates[$service]) && $rates[$service]['cost'] <= $rate['cost']) {
					$this->logger->debug(
						__FILE__,
						__LINE__,
						'Skipping rate for service %s, %s < %s',
						$service,
						$rates[$service]['cost'],
						$rate['cost']
					);

					continue;
				}

				$this->logger->debug(__FILE__, __LINE__, 'Adding rate for service %s, %s', $service, $rate['cost']);

				$rates[$service] = $rate;
			}
		}

		uasort($rates, function ($rate1, $rate2) {
			return $rate1['cost'] > $rate2['cost'] ? 1 : -1;
		});

		return $rates;
	}

	/**
	 * returns true for a FedEx One Rate that is not for FedEx One Rate packaging, unless it is the rate already chosen.
	 * Shippo returns One Rate under the token of the standard service, told apart only by the terms.
	 *
	 * @param array $inRate
	 * @return bool
	 */
	private function isOneRateForAnotherPackaging(array $inRate): bool
	{
		if (
			self::TERMS_ONE_RATE !== ($inRate[self::FIELD_SERVICE_LEVEL][self::FIELD_TERMS] ?? '') ||
			$this->shipmentPayload->getShipmentId()->getRateId() === ($inRate[self::FIELD_OBJECT_ID] ?? '')
		) {
			return false;
		}

		$template = $this->shipmentPayload->getParcels()[0][self::FIELD_TEMPLATE] ?? '';

		return 0 !== strpos($template, self::FEDEX_TEMPLATE_PREFIX);
	}

	/**
	 * returns validation errors
	 *
	 * @param array $addressField
	 * @return array
	 */
	private function getValidationErrors(array $addressField): array
	{
		if (empty($addressField['validation_results']) || false === empty($addressField['validation_results']['is_valid'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Address is valid');

			return [];
		}

		$this->logger->debug(__FILE__, __LINE__, 'Address is invalid: %s', print_r($addressField['validation_results'], true));

		$validationErrors = [];

		foreach ($addressField['validation_results']['messages'] as $errorMessage) {
			if (false === empty($errorMessage['text'])) {
				$validationErrors[] = $errorMessage['text'];
			}
		}

		return $validationErrors;
	}
}
