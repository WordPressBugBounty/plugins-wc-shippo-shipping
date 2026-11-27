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

namespace OneTeamSoftware\ShippingCarrier\Shippo\Type;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Item;
use OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId\ShipmentId;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\Builder\AddressBuilder;

class ShipmentPayload
{
	/**
	 * @var int
	 */
	private const MAX_DESCRIPTION_LENGTH = 45;

	/**
	 * @var string
	 */
	private const RETURN_ADDRESS_KEY = 'return_address';

	/**
	 * @var Payload
	 */
	protected Payload $payload;

	/**
	 * @var AddressBuilder
	 */
	protected AddressBuilder $addressBuilder;

	/**
	 * @var ShipmentId|null
	 */
	private ?ShipmentId $shipmentId = null;

	/**
	 * constructor
	 *
	 * @param Payload $payload
	 */
	public function __construct(Payload $payload)
	{
		$this->payload = $payload;
		$this->addressBuilder = new AddressBuilder();
	}

	/**
	 * returns requested limit
	 *
	 * @return integer
	 */
	public function getLimit(): int
	{
		return $this->payload->getLimit();
	}

	/**
	 * returns date from which we should look up shipments
	 *
	 * @return string
	 */
	public function getObjectCreatedGte(): ?string
	{
		return $this->payload->getStartDate();
	}

	/**
	 * returns shipment id
	 *
	 * @return ShipmentId
	 */
	public function getShipmentId(): ShipmentId
	{
		if (empty($this->shipmentId)) {
			$this->shipmentId = new ShipmentId($this->payload->getShipmentId());
		}

		return $this->shipmentId;
	}

	/**
	 * returns requested ship timestamp
	 *
	 * @return string
	 */
	public function getShipTimeStamp(): string
	{
		return date('Y-m-d\TH:i:s\Z', strtotime($this->payload->getShipTimeStamp() ?? 'now'));
	}

	/**
	 * returns label format
	 *
	 * @return string
	 */
	public function getLabelFormat(): string
	{
		return $this->payload->getLabelFormat();
	}

	/**
	 * returns currency
	 *
	 * @return string
	 */
	public function getCurrency(): string
	{
		return $this->payload->getCurrency();
	}

	/**
	 * returns mode
	 *
	 * @return string
	 */
	public function getMode(): string
	{
		return $this->payload->isSandbox() ? 'test' : 'production';
	}

	/**
	 * returns true if orders should be exported
	 *
	 * @return boolean
	 */
	public function shouldExportOrders(): bool
	{
		return $this->payload->shouldExportOrders();
	}

	/**
	 * returns external order id
	 *
	 * @return string
	 */
	public function getExternalOrderId(): string
	{
		return $this->payload->getExternalOrderId();
	}

	/**
	 * returns extra
	 *
	 * @return array
	 */
	public function getExtra(): ?array
	{
		$extra = [];
		if ($this->payload->isValidateAddress()) {
			$extra['validate'] = true;
		}

		if ($this->payload->isReturn()) {
			$extra['is_return'] = true;
		}

		$reference1 = $this->payload->getOrderId();
		if (false === empty($reference1)) {
			$extra['reference_1'] = (string)$reference1;
		}

		$reference2 = $this->payload->getOrderNumber();
		if (false === empty($reference2)) {
			$extra['reference_2'] = (string)$reference2;
		}

		$insurance = $this->getInsurance();
		if (false === empty($insurance)) {
			$extra['insurance'] = $insurance;
		}

		$signatureConfirmation = $this->getSignatureConfirmation();
		if (false === empty($signatureConfirmation)) {
			$extra['signature_confirmation'] = $signatureConfirmation;
		}

		$cod = $this->getCod();
		if (false === empty($cod)) {
			$extra['COD'] = $cod;
		}

		if ($this->payload->isSaturdayDelivery()) {
			$extra['saturday_delivery'] = true;
		}

		if ($this->payload->isAlcohol()) {
			$extra['alcohol'] = [
				'contains_alcohol' => true,
				'recipient_type' => 'consumer',
			];
		}

		if ($this->payload->isDryIce()) {
			$extra['dry_ice'] = [
				'contains_dry_ice' => true,
				'weight' => $this->payload->getParcelByIndex(0)->getWeight()->getWeight(),
			];
		}

		return empty($extra) ? null : $extra;
	}

	/**
	 * returns metadata
	 *
	 * @return string
	 */
	public function getMetaData(): string
	{
		$metadata = '';
		$orderId = $this->payload->getOrderId();
		if ($orderId > 0) {
			$metadata = sprintf('Order %s', $orderId);
		}
		return $metadata;
	}

	/**
	 * returns origin address
	 *
	 * @return array
	 */
	public function getAddressFrom(): array
	{
		return $this->addressBuilder->build($this->payload->getOrigin());
	}

	/**
	 * returns destination address
	 *
	 * @return array
	 */
	public function getAddressTo(): array
	{
		return $this->addressBuilder->build($this->payload->getDestination());
	}

	/**
	 * returns return address, or an empty array when none is set or it is a return label
	 *
	 * @return array
	 */
	public function getAddressReturn(): array
	{
		// Shippo rejects address_return on return labels
		if ($this->payload->isReturn()) {
			return [];
		}

		// Payload::getReturnAddress() falls back to the origin, so read the key directly
		$returnAddress = $this->payload->getAddress(self::RETURN_ADDRESS_KEY);
		if (empty($returnAddress->getAddressLine1())) {
			return [];
		}

		return $this->addressBuilder->build($returnAddress);
	}

	/**
	 * returns service
	 *
	 * @return string
	 */
	public function getService(): string
	{
		return $this->payload->getService();
	}

	/**
	 * returns carrier
	 *
	 * @return string
	 */
	public function getCarrier(): string
	{
		return $this->payload->getCarrier();
	}

	/**
	 * returns status
	 *
	 * @return string
	 */
	public function getStatus(): string
	{
		return $this->payload->getStatus();
	}

	/**
	 * returns requested parcels
	 *
	 * @return array
	 */
	public function getParcels(): array
	{
		return [$this->getParcel()];
	}

	/**
	 * returns customs declaration
	 *
	 * @return array
	 */
	public function getCustomsDeclaration(): ?array
	{
		if ($this->payload->isDomesticShipment()) {
			return null;
		}

		$customsInfo = [
			'certify' => true,
			'non_delivery_option' => 'RETURN'
		];

		$origin = $this->payload->getOrigin();
		if ($origin->isResidential()) {
			$customsInfo['certify_signer'] = $origin->getName();
		} else {
			$customsInfo['certify_signer'] = $origin->getCompany();
		}

		$customsInfo['invoice'] = $this->payload->getOrderNumber();
		$customsInfo['contents_type'] = $this->payload->getContentType();
		$customsInfo['contents_explanation'] = $this->payload->getDescription();

		$eelPfc = $this->getEelPfc();
		if (!empty($eelPfc)) {
			$customsInfo['eel_pfc'] = $eelPfc;
		}

		$aesItn = trim($this->payload->getString('aesItn'));
		if (!empty($aesItn)) {
			$customsInfo['aes_itn'] = $aesItn;
		}

		$customsInfo['items'] = $this->getCustomsItems();

		return $customsInfo;
	}

	/**
	 * Returns EEL/PFC code for US-origin international shipments.
	 *
	 * Auto-detects based on origin/destination:
	 * - Non-US origin: null (field omitted)
	 * - AES/ITN reference provided: AES_ITN
	 * - US → CA: NOEEI_30_36
	 * - US → other: NOEEI_30_37_a
	 *
	 * @return string|null EEL/PFC code or null for non-US origins
	 */
	private function getEelPfc(): ?string
	{
		$originCountry = strtoupper($this->payload->getOrigin()->getCountry());
		if ($originCountry !== 'US') {
			return null;
		}

		$aesItn = trim($this->payload->getString('aesItn'));
		if (!empty($aesItn)) {
			return 'AES_ITN';
		}

		$destinationCountry = strtoupper($this->payload->getDestination()->getCountry());
		if ($destinationCountry === 'CA') {
			return 'NOEEI_30_36';
		}

		return 'NOEEI_30_37_a';
	}

	/**
	 * returns customs items
	 *
	 * @return array
	 */
	private function getCustomsItems(): array
	{
		$customsItems = [];

		$items = $this->payload->getParcelByIndex(0)->getItems();
		foreach ($items as $item) {
			$customsItems[] = $this->getCustomsItem($item);
		}

		return $customsItems;
	}

	/**
	 * returns UTF8 decoded value
	 *
	 * @param string $value
	 * @return string
	 */
	private function decodeUtf8(string $value): string
	{
		if (false === function_exists('mb_convert_encoding')) {
			return $value;
		}

		return mb_convert_encoding($value, 'UTF-8');
	}

	/**
	 * returns customs item
	 *
	 * @param Item $item
	 * @return array
	 */
	private function getCustomsItem(Item $item): array
	{
		$quantity = $item->getQuantity();
		$weight = $item->getWeight()->getWeight();
		$value = $item->getValue();
		$countryOfOrigin = $item->getOriginCountry();
		$tariff = $item->getTariff();

		$description = preg_replace('/[^\w\d\s]/', '?', $this->decodeUtf8($item->getName()));

		// Shippo CustomsItem schema (https://docs.goshippo.com/spec/shippoapi/public-api.yaml):
		//   value_amount: "Total value of this item, i.e. quantity * value per item."
		//   net_weight:   "Total weight of this item, i.e. quantity * weight per item."
		// $value/$weight here are per-unit, so both must be multiplied by $quantity.
		$customsItem = [
			'description' => substr($description, 0, min(self::MAX_DESCRIPTION_LENGTH, strlen($description))),
			'quantity' => $quantity,
			'value_amount' => round($value * $quantity, 2),
			'value_currency' => $this->payload->getCurrency(),
			'net_weight' => round($weight * $quantity, 2),
			'mass_unit' => $item->getWeight()->getWeightUnit(),
			'origin_country' => $countryOfOrigin,
			'tariff_number' => $tariff
		];

		return $customsItem;
	}

	/**
	 * returns requested parcel
	 *
	 * @return array
	 */
	private function getParcel(): array
	{
		$payloadParcel = $this->payload->getParcelByIndex(0);

		$parcel = [];
		$type = $payloadParcel->getType();
		if (false === empty($type) && 'parcel' !== $type) {
			$parcel['template'] = $type;
		}

		// Use provided weight and dimensions as-is, even if they might be wrong
		$weight = $payloadParcel->getWeight();
		$parcel['weight'] = $weight->getWeight();
		$parcel['mass_unit'] = $weight->getWeightUnit();

		$dimensions = $payloadParcel->getDimensions();
		$parcel['length'] = $dimensions->getLength();
		$parcel['width'] = $dimensions->getWidth();
		$parcel['height'] = $dimensions->getHeight();
		$parcel['distance_unit'] = $dimensions->getDimensionUnit();

		return $parcel;
	}

	/**
	 * returns signature confirmation
	 *
	 * @return string
	 */
	private function getSignatureConfirmation(): string
	{
		$confirmation = '';
		if ($this->payload->isSignature()) {
			$confirmation = $this->payload->getSignatureType();
		}
		return $confirmation;
	}

	/**
	 * returns insurance array
	 *
	 * @return array
	 */
	private function getInsurance(): array
	{
		if (false === $this->payload->isInsurance()) {
			return [];
		}

		$insurance = [
			'amount' => $this->payload->getValue(),
			'currency' => $this->payload->getCurrency(),
		];

		return $insurance;
	}

	/**
	 * returns COD array
	 *
	 * @return array
	 */
	private function getCod(): array
	{
		if (false === $this->payload->isCod() || empty($this->payload->getCodAmount())) {
			return [];
		}

		$cod = [
			'amount' => $this->payload->getCodAmount(),
			'currency' => $this->payload->getCurrency(),
			'payment_method' => $this->payload->getCodMethod(),
		];

		return $cod;
	}
}
