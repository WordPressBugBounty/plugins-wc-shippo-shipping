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

class Parcel
{
	/**
	 * @var DictionaryInterface
	 */
	private DictionaryInterface $dictionary;

	/**
	 * @var array<Item>
	 */
	private ?array $items = null;

	/**
	 * @var string
	 */
	private ?string $freightClass = null;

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
		$this->items = null;
		$this->freightClass = null;
		$this->dimensions = null;
		$this->weight = null;
	}

	/**
	 * returns type
	 *
	 * @return string
	 */
	public function getType(): string
	{
		return $this->dictionary->getString('type');
	}

	/**
	 * returns value
	 *
	 * @return float
	 */
	public function getValue(): float
	{
		if ($this->dictionary->has('value')) {
			return $this->dictionary->getFloat('value');
		}

		$value = $this->calculateValue();
		$this->dictionary->set('value', $value);

		return $value;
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

	/**
	 * returns freight class
	 *
	 * @return string
	 */
	public function getFreightClass(): string
	{
		if (false === $this->dictionary->has('freight_class')) {
			return '';
		}

		if (isset($this->freightClass)) {
			return $this->freightClass;
		}

		$freightClassValue = $this->dictionary->getFloat('freight_class', 500);

		$this->freightClass = 'CLASS_';
		if ($freightClassValue < 100) {
			$this->freightClass .= '0';
		}

		$this->freightClass .= str_replace('.', '_', $freightClassValue . '');

		return $this->freightClass;
	}

	/**
	 * returns parcel items
	 *
	 * @return array<Item>
	 */
	public function getItems(): array
	{
		$this->initItems();

		return $this->items;
	}

	/**
	 * initializes items
	 *
	 * @return void
	 */
	private function initItems(): void
	{
		if (is_array($this->items)) {
			return;
		}

		$this->items = [];
		$items = $this->dictionary->getArray('items');
		foreach ($items as $item) {
			if ($item instanceof Item) {
				$this->items[] = $item;
			}
		}
	}

	/**
	 * calculate parcel's value
	 *
	 * @return float
	 */
	private function calculateValue(): float
	{
		$value = 0;
		$items = $this->getItems();
		foreach ($items as $item) {
			$value += $item->getValue();
		}

		return $value;
	}
}
