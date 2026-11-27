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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;

use DmitryRechkin\Collections\Dictionary\Dictionary;
use DmitryRechkin\Collections\Dictionary\DictionaryInterface;

class Item
{
	/**
	 * @var DictionaryInterface
	 */
	private DictionaryInterface $dictionary;

	/**
	 * @var Dimensions
	 */
	private ?Dimensions $dimensions = null;

	/**
	 * @var Weight
	 */
	private ?Weight $weight = null;

	/**
	 * constructor
	 *
	 * @param DictionaryInterface $dictionary
	 */
	public function __construct(DictionaryInterface $dictionary)
	{
		$this->dictionary = $dictionary;
		$this->dimensions = null;
		$this->weight = null;
	}

	/**
	 * returns id of the item
	 *
	 * @return string
	 */
	public function getId(): string
	{
		return $this->dictionary->getString('id');
	}

	/**
	 * returns name of the item
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return $this->dictionary->getString('name');
	}

	/**
	 * returns item sku
	 *
	 * @return string
	 */
	public function getSku(): string
	{
		return $this->dictionary->getString('sku');
	}

	/**
	 * returns item tariff
	 *
	 * @return string
	 */
	public function getTariff(): string
	{
		return $this->dictionary->getString('tariff');
	}

	/**
	 * returns item manufacturer
	 *
	 * @return string
	 */
	public function getManufacturer(): string
	{
		return $this->dictionary->getString('manufacturer');
	}

	/**
	 * returns manufacturer name
	 *
	 * @return string
	 */
	public function getManufacturerName(): string
	{
		return $this->dictionary->getString('manufacturer_name');
	}

	/**
	 * returns manufacturer address line 1
	 *
	 * @return string
	 */
	public function getManufacturerAddress1(): string
	{
		return $this->dictionary->getString('manufacturer_address1');
	}

	/**
	 * returns manufacturer city
	 *
	 * @return string
	 */
	public function getManufacturerCity(): string
	{
		return $this->dictionary->getString('manufacturer_city');
	}

	/**
	 * returns manufacturer province/state code
	 *
	 * @return string
	 */
	public function getManufacturerProvinceCode(): string
	{
		return $this->dictionary->getString('manufacturer_province_code');
	}

	/**
	 * returns manufacturer postal code
	 *
	 * @return string
	 */
	public function getManufacturerPostalCode(): string
	{
		return $this->dictionary->getString('manufacturer_postal_code');
	}

	/**
	 * returns manufacturer country code
	 *
	 * @return string
	 */
	public function getManufacturerCountryCode(): string
	{
		return $this->dictionary->getString('manufacturer_country_code');
	}

	/**
	 * returns country of origin
	 *
	 * @return string
	 */
	public function getOriginCountry(): string
	{
		return $this->dictionary->getString('origin_country');
	}

	/**
	 * returns item value
	 *
	 * @return float
	 */
	public function getValue(): float
	{
		return $this->dictionary->getFloat('value');
	}

	/**
	 * returns currency
	 *
	 * @return string
	 */
	public function getCurrency(): string
	{
		return $this->dictionary->getString('currency');
	}

	/**
	 * returns number of these items in the parcel
	 *
	 * @return integer
	 */
	public function getQuantity(): int
	{
		return $this->dictionary->getInt('quantity', 1);
	}

	/**
	 * returns dimensions
	 *
	 * @return Dimensions
	 */
	public function getDimensions(): Dimensions
	{
		if (isset($this->dimensions)) {
			return $this->dimensions;
		}

		$dimensions = $this->dictionary->get('dimensions');
		if (false === ($dimensions instanceof Dimensions)) {
			$dimensions = new Dimensions(new Dictionary([]));
		}
		$this->dimensions = $dimensions;

		return $this->dimensions;
	}

	/**
	 * returns item weight
	 *
	 * @return Weight
	 */
	public function getWeight(): Weight
	{
		if (isset($this->weight)) {
			return $this->weight;
		}

		$weight = $this->dictionary->get('weight');
		if (false === ($weight instanceof Weight)) {
			$weight = new Weight(new Dictionary([]));
		}
		$this->weight = $weight;

		return $this->weight;
	}
}
