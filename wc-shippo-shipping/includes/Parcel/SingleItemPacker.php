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

use OneTeamSoftware\Logger\LoggerInterface;

class SingleItemPacker implements PackerInterface
{
	/**
	 * @var Logger
	 */
	protected $logger;

	/**
	 * @var Fitter
	 */
	protected $fitter;

	/**
	 * @var array<Parcel>
	 */
	protected $parcels;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param FitterInterface $fitter
	 */
	public function __construct(LoggerInterface $logger, FitterInterface $fitter)
	{
		$this->logger = $logger;
		$this->fitter = $fitter;
		$this->parcels = [];
	}

	/**
	 * sets boxes
	 *
	 * @param array $boxes
	 * @return void
	 */
	public function setBoxes(array $boxes): void
	{
		// not implemented
	}

	/**
	 * returns an array of currently packed parcels
	 *
	 * @return array<Parcel>
	 */
	public function getParcels(): array
	{
		return $this->parcels;
	}

	/**
	 * start packing and reset the state
	 *
	 * @return void
	 */
	public function restart(): void
	{
		$this->parcels = [];
	}

	/**
	 * adds item to a parcel
	 *
	 * @param Item $item
	 * @param int $quantity
	 * @return void
	 */
	public function addItem(Item $item, int $quantity = 1): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'addItem, item: %s with quantity %d', print_r($item->toArray(), true), $quantity);

		for ($idx = 0; $idx < $quantity; ++$idx) {
			$this->parcels[] = $this->getItemAsParcel($item);
		}
	}

	/**
	 * puts a given item into a parcel of its own dimension and weight
	 *
	 * @param Item $item
	 * @return Parcel
	 */
	protected function getItemAsParcel(Item &$item): Parcel
	{
		$itemAsArray = $item->toArray();
		// convert item to a box
		$boxData = $itemAsArray;
		// use the entire item configuration as a box name
		$boxData['boxName'] = $this->createBoxName($itemAsArray);
		// we don't want to use the weight of the item as a box weight
		unset($boxData['weight']);

		$parcel = new Parcel(new Box($boxData), $this->fitter);
		$itemAsArray['allowedBoxNames'][] = $boxData['boxName'];

		$parcel->addItem(new Item($itemAsArray));

		$this->logger->debug(__FILE__, __LINE__, 'pack item as a parcel %s', print_r($parcel->toArray(), true));

		return $parcel;
	}

	/**
	 * creates a box name for an item
	 *
	 * @param array $itemAsArray
	 * @return string
	 */
	protected function createBoxName(array $itemAsArray): string
	{
		$boxName = '';
		if (isset($itemAsArray['id'])) {
			$boxName = '#' . $itemAsArray['id'];
		}

		if (isset($itemAsArray['name'])) {
			$boxName .= !empty($boxName) ? ',' : '';
			$boxName .= $itemAsArray['name'];
		}

		return $boxName;
	}
}
