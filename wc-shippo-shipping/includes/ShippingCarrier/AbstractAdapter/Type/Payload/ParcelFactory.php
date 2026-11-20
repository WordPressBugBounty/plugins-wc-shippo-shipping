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

use DmitryRechkin\Collections\Dictionary\DictionaryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

class ParcelFactory
{
	/**
	 * @var TypesInterface
	 */
	private $types;

	/**
	 * @var DimensionsFactory
	 */
	private $dimensionsFactory;

	/**
	 * @var WeightFactory
	 */
	private $weightFactory;

	/**
	 * @var ItemFactory
	 */
	private $ItemFactory;

	/**
	 * constructor
	 *
	 * @param TypesInterface $types
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 * @param ItemFactory $ItemFactory
	 */
	public function __construct(
		TypesInterface $types,
		DimensionsFactory $dimensionsFactory,
		WeightFactory $weightFactory,
		ItemFactory $ItemFactory
	) {
		$this->types = $types;
		$this->dimensionsFactory = $dimensionsFactory;
		$this->weightFactory = $weightFactory;
		$this->ItemFactory = $ItemFactory;
	}

	/**
	 * creates parcel from a given dictionary
	 *
	 * @param DictionaryInterface $dictionary
	 * @return Parcel
	 */
	public function create(DictionaryInterface $dictionary): Parcel
	{
		$data = [];

		if ($dictionary->has('type')) {
			$packageTypes = $this->types->getPackageTypes();

			$type = $packageTypes->getKey($dictionary->getString('type'));
			$data['type'] = empty($type) ? $packageTypes->getDefaultKey() : $type;
		}

		$data['dimensions'] = $this->dimensionsFactory->create($dictionary->getDictionary('dimensions'));
		$data['weight'] = $this->weightFactory->create($dictionary->getDictionary('weight'));

		if ($dictionary->has('freight_class')) {
			$data['freight_class'] = $dictionary->getFloat('freight_class');
		}

		$this->addItemsTo($data, $dictionary);

		return new Parcel($dictionary->withArray($data));
	}

	/**
	 * returns array of parcel items
	 *
	 * @param array $data
	 * @param DictionaryInterface $dictionary
	 * @return void
	 */
	private function addItemsTo(array &$data, DictionaryInterface $dictionary): void
	{
		$newItems = [];
		$items = $dictionary->getArray('items');
		foreach ($items as $item) {
			if ($this->isValidItemArray($item)) {
				$newItems[] = $this->ItemFactory->create($dictionary->withArray($item), $dictionary);
			}
		}

		$data['items'] = $newItems;
	}

	/**
	 * returns true when a given item array is valid
	 *
	 * @param array $item
	 * @return boolean
	 */
	private function isValidItemArray(array $item): bool
	{
		if (false === is_array($item)) {
			return false;
		}

		if (empty($item['name'])) {
			return false;
		}

		if (empty($item['weight'])) {
			return false;
		}

		if (empty($item['quantity'])) {
			return false;
		}

		return true;
	}
}
