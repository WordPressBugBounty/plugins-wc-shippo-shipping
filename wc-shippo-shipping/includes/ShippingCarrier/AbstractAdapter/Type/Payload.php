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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type;

use DmitryRechkin\Collections\Dictionary\DictionaryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Address;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\AddressFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Dimensions;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\DimensionsFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ItemFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Parcel;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ParcelsFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Weight;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\WeightFactory;

class Payload
{
	/**
	 * @var DictionaryInterface
	 */
	protected DictionaryInterface $dictionary;

	/**
	 * @var TypesInterface
	 */
	protected TypesInterface $types;

	/**
	 * @var ParcelsFactory
	 */
	protected ParcelsFactory $parcelsFactory;

	/**
	 * @var AddressFactory
	 */
	protected AddressFactory $addressFactory;

	/**
	 * @var ItemFactory
	 */
	protected ItemFactory $itemFactory;

	/**
	 * @var DimensionsFactory
	 */
	protected DimensionsFactory $dimensionsFactory;

	/**
	 * @var WeightFactory
	 */
	protected WeightFactory $weightFactory;

	/**
	 * @var array<Parcel>
	 */
	protected ?array $parcels = null;

	/**
	 * @var array<string,array<\OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Item>>
	 */
	protected array $itemsPerKey;

	/**
	 * @var array<string,Dimensions>
	 */
	protected array $dimensionsPerKey;

	/**
	 * @var array<string,Weight>
	 */
	protected array $weightPerKey;

	/**
	 * @var array<mixed>
	 */
	protected array $addressesPerKey;

	/**
	 * constructor
	 *
	 * @param DictionaryInterface $dictionary
	 * @param TypesInterface $types
	 * @param ParcelsFactory $parcelsFactory
	 * @param AddressFactory $addressFactory
	 * @param ItemFactory $itemFactory
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 */
	public function __construct(
		DictionaryInterface $dictionary,
		TypesInterface $types,
		ParcelsFactory $parcelsFactory,
		AddressFactory $addressFactory,
		ItemFactory $itemFactory,
		DimensionsFactory $dimensionsFactory,
		WeightFactory $weightFactory
	) {
		$this->dictionary = $dictionary;
		$this->types = $types;
		$this->parcelsFactory = $parcelsFactory;
		$this->addressFactory = $addressFactory;
		$this->itemFactory = $itemFactory;
		$this->dimensionsFactory = $dimensionsFactory;
		$this->weightFactory = $weightFactory;

		$this->parcels = null;
		$this->itemsPerKey = [];
		$this->dimensionsPerKey = [];
		$this->weightPerKey = [];
		$this->addressesPerKey = [];
	}

	/**
	 * make sure that it won't crash if unknown method will be called
	 *
	 * @param string $methodName
	 * @param array $arguments
	 * @return mixed
	 */
	public function __call(string $methodName, array $arguments)
	{
		return null;
	}

	/**
	 * returns settings as a dictionary
	 *
	 * @return DictionaryInterface
	 */
	public function getSettings(): DictionaryInterface
	{
		return $this->dictionary->getDictionary('settings');
	}

	/**
	 * returns types
	 *
	 * @return TypesInterface
	 */
	public function getTypes(): TypesInterface
	{
		return $this->types;
	}

	/**
	 * returns data as array
	 *
	 * @return array
	 * @deprecated We should not ever use this method, it is only left because of the MockEndPoint
	 */
	public function toArray(): array
	{
		return $this->dictionary->toArray();
	}

	/**
	 * returns true when a given property exists
	 *
	 * @param string $key
	 * @return boolean
	 */
	public function has(string $key): bool
	{
		return $this->dictionary->has($key);
	}

	/**
	 * returns value for given property
	 *
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public function get(string $key, $default = null)
	{
		return $this->dictionary->get($key, $default);
	}

	/**
	 * returns a value of a requested property as bool
	 *
	 * @param string $key
	 * @return boolean
	 */
	public function getBool(string $key): bool
	{
		return $this->dictionary->getBool($key);
	}

	/**
	 * returns a value of a requested property as array
	 *
	 * @param string $key
	 * @param array $default
	 * @return array
	 */
	public function getArray(string $key, array $default = []): array
	{
		return $this->dictionary->getArray($key, $default);
	}

	/**
	 * returns a value of a requested property as address
	 *
	 * @param string $key
	 * @return Address
	 */
	public function getAddress(string $key): Address
	{
		if (false === isset($this->addressesPerKey[$key])) {
			$this->addressesPerKey[$key] = $this->addressFactory->create($this->dictionary->getDictionary($key));
		}

		return $this->addressesPerKey[$key];
	}

	/**
	 * returns a value of a requested property as string
	 *
	 * @param string $key
	 * @param string $default
	 * @return string
	 */
	public function getDate(string $key, string $default = ''): string
	{
		$value = $this->dictionary->get($key, $default);
		if (false === empty($value)) {
			$value = date('Y-m-d', strtotime($value));
		}

		return $value;
	}

	/**
	 * returns a value of a requested property as timestamp string
	 *
	 * @param string $key
	 * @param string $default
	 * @return string
	 */
	public function getTimeStamp(string $key, string $default = ''): string
	{
		$value = $this->dictionary->get($key, $default);
		if (false === empty($value)) {
			$value = date('Y-m-d\TH:i:s', strtotime($value));
		}

		return $value;
	}

	/**
	 * returns a value of a requested property as float
	 *
	 * @param string $key
	 * @param float $default
	 * @return float
	 */
	public function getNumber(string $key, float $default = 0): float
	{
		return $this->dictionary->getFloat($key, $default);
	}

	/**
	 * returns a value of requested property as string
	 *
	 * @param string $key
	 * @param string $default
	 * @return string
	 */
	public function getString(string $key, string $default = ''): string
	{
		return $this->dictionary->getString($key, $default);
	}

	/**
	 * returns requested items
	 *
	 * @param string $key
	 * @return array<\OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Item>
	 */
	public function getItems(string $key): array
	{
		if (isset($this->itemsPerKey[$key])) {
			return $this->itemsPerKey[$key];
		}

		$items = [];
		$inItemsAsArray = $this->dictionary->getArray($key);
		foreach ($inItemsAsArray as $inItemAsArray) {
			if (false === empty($inItemAsArray) && is_array($inItemAsArray)) {
				$items[] = $this->itemFactory->create($this->dictionary->withArray($inItemAsArray));
			}
		}
		$this->itemsPerKey[$key] = $items;

		return $items;
	}

	/**
	 * returns dimensions for a given key
	 *
	 * @param string $key
	 * @return Dimensions
	 */
	public function getDimensions(string $key): Dimensions
	{
		if (isset($this->dimensionsPerKey[$key])) {
			return $this->dimensionsPerKey[$key];
		}

		$dimensions = $this->dimensionsFactory->create($this->dictionary->getDictionary($key));
		$this->dimensionsPerKey[$key] = $dimensions;

		return $dimensions;
	}

	/**
	 * returns weight for a given key
	 *
	 * @param string $key
	 * @return Weight
	 */
	public function getWeight(string $key): Weight
	{
		if (isset($this->weightPerKey[$key])) {
			return $this->weightPerKey[$key];
		}

		$weight = $this->weightFactory->create($this->dictionary->getDictionary($key));
		$this->weightPerKey[$key] = $weight;

		return $weight;
	}

	/**
	 * returns requested carrier
	 *
	 * @return string
	 */
	public function getCarrier(): string
	{
		return $this->dictionary->getString('carrier');
	}

	/**
	 * returns requested carriers
	 *
	 * @return array
	 */
	public function getCarriers(): array
	{
		return $this->dictionary->getArray('carriers');
	}

	/**
	 * returns requested batch id
	 *
	 * @return string
	 */
	public function getBatchId(): string
	{
		return $this->dictionary->getString('batch_id');
	}

	/**
	 * returns requested manifest id
	 *
	 * @return string
	 */
	public function getManifestId(): string
	{
		return $this->dictionary->getString('manifest_id');
	}

	/**
	 * returns requested shipment id
	 *
	 * @return string
	 */
	public function getShipmentId(): string
	{
		return $this->dictionary->getString('id', $this->dictionary->getString('shipment_id'));
	}

	/**
	 * returns requested shipment ids
	 *
	 * @return array
	 */
	public function getShipmentIds(): array
	{
		return $this->dictionary->getArray('shipment_ids');
	}

	/**
	 * returns requested content type
	 *
	 * @return string
	 */
	public function getContentType(): string
	{
		$contentTypes = $this->types->getContentTypes();

		$contentType = $contentTypes->getValue(
			$this->dictionary->getString('content_type', $this->dictionary->getString('contents'))
		);

		return empty($contentType) ? $contentTypes->getDefaultValue() : $contentType;
	}

	/**
	 * returns requested description
	 *
	 * @return string
	 */
	public function getDescription(): string
	{
		return $this->dictionary->getString('description');
	}

	/**
	 * returns requested status
	 *
	 * @return string
	 */
	public function getStatus(): string
	{
		return $this->types->getStatuses()->getKey($this->dictionary->getString('status'));
	}

	/**
	 * returns requested store
	 *
	 * @return string
	 */
	public function getStore(): string
	{
		return $this->types->getStores()->getKey($this->dictionary->getString('store'));
	}

	/**
	 * returns requested warehouse
	 *
	 * @return string
	 */
	public function getWarehouse(): string
	{
		return $this->types->getWarehouses()->getKey($this->dictionary->getString('warehouse'));
	}

	/**
	 * returns requested label format
	 *
	 * @return string
	 */
	public function getLabelFormat(): string
	{
		$labelFormats = $this->types->getLabelFormats();
		$labelFormat = $labelFormats->getKey($this->dictionary->getString('label_format'));

		return empty($labelFormat) ? $labelFormats->getDefaultKey() : $labelFormat;
	}

	/**
	 * returns requested address
	 *
	 * @return Address
	 */
	public function getOrigin(): Address
	{
		return $this->getAddress('origin');
	}

	/**
	 * returns return address
	 *
	 * @return Address
	 */
	public function getReturnAddress(): Address
	{
		if (false === $this->dictionary->has('return_address')) {
			return $this->getOrigin();
		}

		return $this->getAddress('return_address');
	}

	/**
	 * returns requested destination
	 *
	 * @return Address
	 */
	public function getDestination(): Address
	{
		return $this->getAddress('destination');
	}

	/**
	 * returns requested service
	 *
	 * @return string
	 */
	public function getService(): string
	{
		return $this->dictionary->getString('service', '');
	}

	/**
	 * returns order shipping service name
	 *
	 * @return string
	 */
	public function getServiceName(): string
	{
		$services = $this->types->getServices();
		$serviceName = $service = $this->getService();
		if (false === empty($service) && $services->has($service)) {
			$serviceName = $this->types->getServices()->getValue($service);
		}

		return $serviceName;
	}

	/**
	 * returns true if requested order is local
	 *
	 * @return boolean
	 */
	public function isDomesticShipment(): bool
	{
		$destination = $this->getDestination();

		if ($this->isMilitaryAddress($destination)) {
			return false;
		}

		return $this->getOrigin()->getCountry() === $destination->getCountry();
	}

	/**
	 * returns requested order number
	 *
	 * @return string
	 */
	public function getOrderNumber(): string
	{
		$orderNumber = $this->dictionary->getString('order_number');
		if (empty($orderNumber)) {
			$orderNumber = $this->dictionary->getString('order_id');
		}

		return $orderNumber;
	}

	/**
	 * returns requested order id
	 *
	 * @return integer
	 */
	public function getOrderId(): int
	{
		return $this->dictionary->getInt('order_id');
	}

	/**
	 * returns external order id
	 *
	 * @return string
	 */
	public function getExternalOrderId(): string
	{
		return $this->dictionary->getString('external_order_id');
	}

	/**
	 * returns true when export orders has been requested
	 *
	 * @return boolean
	 */
	public function shouldExportOrders(): bool
	{
		return $this->dictionary->getBool('export_orders') && false === $this->isReturn();
	}

	/**
	 * returns requested currency
	 *
	 * @return string
	 */
	public function getCurrency(): string
	{
		$currencies = $this->types->getCurrencies();
		$currency = $currencies->getValue($this->dictionary->getString('currency'));

		return empty($currency) ? $currencies->getDefaultValue() : $currency;
	}

	/**
	 * returns requested value
	 *
	 * @return float
	 */
	public function getValue(): float
	{
		return $this->dictionary->getFloat('value');
	}

	/**
	 * returns parcels
	 *
	 * @return array<Parcel>
	 */
	public function getParcels(): array
	{
		$this->initParcels();

		return $this->parcels;
	}

	/**
	 * returns a number of parcels
	 *
	 * @return integer
	 */
	public function getParcelsCount(): int
	{
		$this->initParcels();

		return count($this->parcels);
	}

	/**
	 * returns parcel by a given index
	 *
	 * @param int $index
	 * @return Parcel
	 */
	public function getParcelByIndex(int $index): Parcel
	{
		$this->initParcels();

		if ($index < 0 || $index >= count($this->parcels)) {
			$index = 0;
		}

		return $this->parcels[$index] ?? new Parcel($this->dictionary->withArray([]));
	}

	/**
	 * returns requested ship date
	 *
	 * @return string|null
	 */
	public function getShipDate(): ?string
	{
		if ($this->dictionary->has('ship_date')) {
			return $this->getDate('ship_date');
		}

		return null;
	}

	/**
	 * returns requested ship timestamp
	 *
	 * @return string|null
	 */
	public function getShipTimeStamp(): ?string
	{
		if ($this->dictionary->has('ship_date')) {
			return $this->getTimeStamp('ship_date');
		}

		return null;
	}

	/**
	 * returns requested tracking code
	 *
	 * @return string
	 */
	public function getTrackingCode(): string
	{
		return $this->dictionary->getString('carrier_tracking_code');
	}

	/**
	 * returns requested limit
	 *
	 * @return integer
	 */
	public function getLimit(): int
	{
		return $this->dictionary->getInt('limit', 100);
	}

	/**
	 * returns requested start date
	 *
	 * @return string
	 */
	public function getStartDate(): string
	{
		return $this->getDate('start_date');
	}

	/**
	 * returns true is sandbox mode is requested
	 *
	 * @return boolean
	 */
	public function isSandbox(): bool
	{
		return $this->dictionary->getBool('sandbox');
	}

	/**
	 * returns true if return label is requested
	 *
	 * @return boolean
	 */
	public function isReturn(): bool
	{
		return $this->dictionary->getBool('return');
	}

	/**
	 * returns true if validate address is requested
	 *
	 * @return boolean
	 */
	public function isValidateAddress(): bool
	{
		return $this->dictionary->getBool('validate_address');
	}

	/**
	 * returns true if media mail is requested
	 *
	 * @return boolean
	 */
	public function isMediaMail(): bool
	{
		return 'exclude' !== $this->getMediaMail();
	}

	/**
	 * returns requested medial mail
	 *
	 * @return string
	 */
	public function getMediaMail(): string
	{
		$value = $this->dictionary->getString('media_mail', 'exclude');

		if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
			$value = 'include';
		}

		if (!in_array($value, ['exclude', 'only', 'include'], true)) {
			$value = 'exclude';
		}

		return $value;
	}

	/**
	 * returns true if insurance is requested
	 *
	 * @return boolean
	 */
	public function isInsurance(): bool
	{
		return $this->dictionary->getBool('insurance');
	}

	/**
	 * returns true if signature is requested
	 *
	 * @return boolean
	 */
	public function isSignature(): bool
	{
		return $this->dictionary->getBool('signature') || '' !== $this->getSignatureType();
	}

	/**
	 * returns requested signature type
	 *
	 * @return string
	 */
	public function getSignatureType(): string
	{
		return $this->types->getSignatureTypes()->getValue($this->dictionary->getString('signature_type'));
	}

	/**
	 * returns true if alcohol is requested
	 *
	 * @return boolean
	 */
	public function isAlcohol(): bool
	{
		return $this->dictionary->getBool('alcohol');
	}

	/**
	 * returns true if dry ice is requested
	 *
	 * @return boolean
	 */
	public function isDryIce(): bool
	{
		return $this->dictionary->getBool('dry_ice');
	}

	/**
	 * returns true if COD is requested
	 *
	 * @return boolean
	 */
	public function isCod(): bool
	{
		return $this->dictionary->getBool('cod');
	}

	/**
	 * returns COD amount
	 *
	 * @return float
	 */
	public function getCodAmount(): float
	{
		return $this->dictionary->getFloat('cod_amount', $this->getValue());
	}

	/**
	 * returns COD payment method
	 *
	 * @return string
	 */
	public function getCodMethod(): string
	{
		$codMethods = $this->types->getCodMethods();
		$codMethod = $codMethods->getValue($this->dictionary->getString('cod_method'));

		return empty($codMethod) ? $codMethods->getDefaultValue() : $codMethod;
	}

	/**
	 * returns true if Saturday delivery is requested
	 *
	 * @return boolean
	 */
	public function isSaturdayDelivery(): bool
	{
		return $this->dictionary->getBool('saturday_delivery');
	}

	/**
	 * returns true if hold for pickup is requested
	 *
	 * @return boolean
	 */
	public function isHoldForPickup(): bool
	{
		return $this->dictionary->getBool('hold_for_pickup');
	}

	/**
	 * initializes parcels
	 *
	 * @return void
	 */
	protected function initParcels(): void
	{
		if (is_array($this->parcels)) {
			return;
		}

		$this->parcels = $this->parcelsFactory->create($this->dictionary->getDictionary('parcels'));
	}

	/**
	 * returns true if requested order is for military address
	 *
	 * @param Address $address
	 * @return boolean
	 */
	private function isMilitaryAddress(Address $address): bool
	{
		if ($address->getCountry() !== 'US') {
			return false;
		}

		$addressPattern = '/^(APO|FPO|DPO)/i';
		if (
			!preg_match($addressPattern, $address->getCity()) &&
			!preg_match($addressPattern, $address->getAddressLine1()) &&
			!preg_match($addressPattern, $address->getAddressLine2())
		) {
			return false;
		}

		$statePattern = '/^(AE|AA|AP)$/i';
		if (!preg_match($statePattern, $address->getState())) {
			return false;
		}

		return true;
	}
}
