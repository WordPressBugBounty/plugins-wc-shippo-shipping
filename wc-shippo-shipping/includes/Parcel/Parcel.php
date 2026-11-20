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

namespace OneTeamSoftware\Parcel;

class Parcel
{
	/**
	 * @var Box
	 */
	protected $box;

	/**
	 * @var Fitter
	 */
	protected $fitter;

	/**
	 * @var array
	 */
	protected $items;

	/**
	 * @var float
	 */
	protected $contentsVolume;

	/**
	 * @var float
	 */
	protected $contentsValue;

	/**
	 * @var float
	 */
	protected $contentsWeight = 0;

	/**
	 * constructor
	 *
	 * @param Box $box
	 * @param FitterInterface $fitter
	 */
	public function __construct(Box $box, FitterInterface $fitter)
	{
		$this->box = $box;
		$this->fitter = $fitter;
		$this->items = [];
		$this->contentsVolume = 0;
		$this->contentsValue = 0;
		$this->contentsWeight = 0;
	}

	/**
	 * returns current box
	 *
	 * @return Box
	 */
	public function &getBox(): Box
	{
		return $this->box;
	}

	/**
	 * returns true when parcel has something inside
	 *
	 * @return boolean
	 */
	public function hasItems(): bool
	{
		return !empty($this->items);
	}

	/**
	 * returns array of items with their quantity
	 *
	 * @return array
	 */
	public function &getItems(): array
	{
		return $this->items;
	}

	/**
	 * returns total weight of the box
	 *
	 * @return float
	 */
	public function getWeight(): float
	{
		return $this->box->getWeight() + $this->contentsWeight;
	}

	/**
	 * returns contents value
	 *
	 * @return float
	 */
	public function getValue(): float
	{
		return $this->contentsValue;
	}

	/**
	 * returns contents weight
	 *
	 * @return float
	 */
	public function getContentsWeight(): float
	{
		return $this->contentsWeight;
	}

	/**
	 * returns contents volume
	 *
	 * @return float
	 */
	public function getContentsVolume(): float
	{
		return $this->contentsVolume;
	}

	/**
	 * returns parcel with its contents as an array
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		$parcel = $this->box->toArray();
		$parcel['contentsWeight'] = $this->contentsWeight;
		$parcel['volume'] = $this->contentsVolume;
		$parcel['weight'] = $this->getWeight();
		$parcel['value'] = $this->contentsValue;
		$parcel['items'] = [];

		foreach ($this->items as &$itemRef) {
			/**
			 * @var Item
			 */
			$item = &$itemRef['item'];
			$itemData = $item->toArray();
			$itemData['quantity'] = $itemRef['quantity'];

			$parcel['items'][$item->getId()] = $itemData;
		}

		return $parcel;
	}

	/**
	 * sets box
	 *
	 * @param Box $box
	 * @return boolean
	 */
	public function setBox(Box $box): bool
	{
		if ($this->fitter->canBoxFit($box, $this)) {
			$this->box = $box;

			return true;
		}

		return false;
	}

	/**
	 * adds item to the box
	 *
	 * @param Item $item
	 * @return boolean
	 */
	public function addItem(Item $item): bool
	{
		if (!$this->fitter->canItemFit($item, 1, $this)) {
			return false;
		}

		$id = $item->getId();

		if (empty($this->items[$id])) {
			$boxItem = [
				'item' => $item,
				'quantity' => 1,
			];

			$this->items[$id] = $boxItem;
		} else {
			$this->items[$id]['quantity'] += 1;
		}

		$this->contentsValue += $item->getValue();
		$this->contentsVolume += $item->getVolume();
		$this->contentsWeight += $item->getWeight();

		return true;
	}
}
