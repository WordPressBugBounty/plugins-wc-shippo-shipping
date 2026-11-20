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

class Fitter implements FitterInterface
{
	/**
	 * @var LoggerInterface
	 */
	protected $logger;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
	}

	/**
	 * checks if a given box can fit parcel contents
	 *
	 * @param Box $box
	 * @param Parcel $parcel
	 * @return boolean
	 */
	public function canBoxFit(Box &$box, Parcel &$parcel): bool
	{
		$items = &$parcel->getItems();

		// Check max items limit if set and greater than 0
		$maxItems = $box->getMaxItems();
		if ($maxItems > 0) {
			$totalItems = $this->getTotalItems($items);
			if ($totalItems > $maxItems) {
				$this->logger->debug(__FILE__, __LINE__, 'Total items %d exceeds box max items limit of %d', $totalItems, $maxItems);
				return false;
			}
		}

		$contentsWeight = 0;
		$contentsVolume = 0;
		$canBoxFit = true;

		foreach ($items as &$itemRef) {
			if (empty($itemRef['item']) || empty($itemRef['quantity']) || !($itemRef['item'] instanceof Item)) {
				$this->logger->debug(__FILE__, __LINE__, 'Item reference is invalid');
				$canBoxFit = false;
				break;
			}

			$item = &$itemRef['item'];
			$quantity = $itemRef['quantity'];

			if (!$this->canItemWithQuantityFitIntoBox($item, $quantity, $box, $contentsWeight, $contentsVolume)) {
				$canBoxFit = false;
				break;
			}
		}

		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'Box %s can %s fit parcel %s',
			print_r($box->toArray(), true),
			($canBoxFit ? '' : 'not'),
			print_r($parcel->toArray(), true)
		);

		return $canBoxFit;
	}

	/**
	 * checks if item with a given quantity can fit into a given parcel
	 *
	 * @param Item $item
	 * @param int $quantity
	 * @param Parcel $parcel
	 * @return boolean
	 */
	public function canItemFit(Item &$item, int $quantity, Parcel &$parcel): bool
	{
		$box = &$parcel->getBox();

		// Check max items limit if set and greater than 0
		if (!$this->isBelowMaxItemsCapacity($box, $parcel->getItems(), $quantity)) {
			return false;
		}

		$contentsWeight = $parcel->getContentsWeight();
		$contentsVolume = $parcel->getContentsVolume();

		return $this->canItemWithQuantityFitIntoBox($item, $quantity, $box, $contentsWeight, $contentsVolume, $parcel);
	}

	/**
	 * checks if item with a given quantity can fit into a given box
	 *
	 * @param Item $item
	 * @param int $quantity
	 * @param Box $box
	 * @param float $contentsWeight
	 * @param float $contentsVolume
	 * @return boolean
	 */
	protected function canItemWithQuantityFitIntoBox(Item &$item, int $quantity, Box &$box, float $contentsWeight, float $contentsVolume): bool
	{
		// if box is not in the item's allowed box names list, then item cannot fit into the box
		if (!in_array($box->getName(), $item->getAllowedBoxNames(), true)) {
			$this->logger->debug(__FILE__, __LINE__, 'Box %s is not allowed for item %s', $box->getName(), print_r($item->toArray(), true));
			return false;
		}

		$canItemFit = true;

		for ($idx = 0; $canItemFit && $idx < $quantity; ++$idx) {
			if (!$this->canItemFitIntoBox($item, $box, $contentsWeight, $contentsVolume)) {
				$canItemFit = false;
				break;
			}

			$contentsWeight += $item->getWeight();
			$contentsVolume += $item->getVolume();
		}

		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'Item %d x %s can %s fit into box %s with contents weight %s and contents volume %s',
			$quantity,
			print_r($item->toArray(), true),
			($canItemFit ? '' : 'not'),
			print_r($box->toArray(), true),
			$contentsWeight,
			$contentsVolume
		);

		return $canItemFit;
	}

	/**
	 * checks if item fit into a given box
	 *
	 * @param Item $item
	 * @param Box $box
	 * @param float $contentsWeight
	 * @param float $contentsVolume
	 * @return boolean
	 */
	protected function canItemFitIntoBox(Item &$item, Box &$box, float $contentsWeight, float $contentsVolume): bool
	{
		if (0 < $box->getMaxWeight() && $box->getMaxWeight() < ($contentsWeight + $item->getWeight())) {
			$this->logger->debug(__FILE__, __LINE__, 'Current contents weight with the weight of the item are greater than max weight of the box');
			return false;
		}

		if (0 < $box->getMaxVolume() && $box->getMaxVolume() < ($contentsVolume + $item->getVolume())) {
			$this->logger->debug(__FILE__, __LINE__, 'Current contents volume with the volume of the item are greater than max weight of the box');
			return false;
		}

		return $this->canItemDimensionsFitIntoBoxDimensions($item, $box);
	}

	/**
	 * checks if item dimensions can fit into box dimensions
	 *
	 * @param Item $item
	 * @param Box $box
	 * @return boolean
	 */
	protected function canItemDimensionsFitIntoBoxDimensions(Item &$item, Box &$box): bool
	{
		$itemDimensions = $this->getItemDimensions($item);
		$innerBoxDimensions = $this->getInnerBoxDimensions($box);

		foreach ($itemDimensions as $itemDimension) {
			foreach ($innerBoxDimensions as $key => $innerBoxDimension) {
				if ($itemDimension <= $innerBoxDimension) {
					unset($innerBoxDimensions[$key]);
					break;
				}
			}
		}

		if (false === empty($innerBoxDimensions)) {
			$this->logger->debug(__FILE__, __LINE__, 'Dimensions that did not fit %s', print_r($innerBoxDimensions, true));
		}

		return empty($innerBoxDimensions);
	}

	/**
	 * return inner box dimensions
	 *
	 * @param Box $box
	 * @return array
	 */
	protected function getInnerBoxDimensions(Box &$box): array
	{
		$padding = 2 * $box->getThickness();

		$innerBoxDimensions = [
			$box->getLength() - $padding,
			$box->getWidth() - $padding,
			$box->getHeight() - $padding,
		];

		sort($innerBoxDimensions);

		return $innerBoxDimensions;
	}

	/**
	 * returns item dimensions
	 *
	 * @param Item $item
	 * @return array
	 */
	protected function getItemDimensions(Item &$item): array
	{
		$itemDimensions = [
			$item->getLength(),
			$item->getWidth(),
			$item->getHeight(),
		];

		sort($itemDimensions);

		return $itemDimensions;
	}

	/**
	 * returns true when a given dimension can fit into a given box
	 *
	 * @param float $dimension
	 * @param Box $box
	 * @return boolean
	 */
	protected function canFitDimensionIntoBox(float $dimension, Box &$box): bool
	{
		$padding = 2 * $box->getThickness();

		if ($dimension <= ($box->getLength() - $padding)) {
			return true;
		}

		if ($dimension <= ($box->getWidth() - $padding)) {
			return true;
		}

		if ($dimension <= ($box->getHeight() - $padding)) {
			return true;
		}

		return false;
	}

	/**
	 * returns total number of items in a parcel
	 *
	 * @param array $items
	 * @return integer
	 */
	protected function getTotalItems(array &$items): int
	{
		$totalItems = 0;
		foreach ($items as &$itemRef) {
			if (!empty($itemRef['quantity'])) {
				$totalItems += $itemRef['quantity'];
			}
		}
		return $totalItems;
	}

	/**
	 * checks if additional items can be added to a box without exceeding max items limit
	 *
	 * @param Box $box
	 * @param array $items
	 * @param int $additionalItems
	 * @return boolean
	 */
	protected function isBelowMaxItemsCapacity(Box &$box, array &$items, int $additionalItems): bool
	{
		$maxItems = $box->getMaxItems();
		if ($maxItems === 0) {
			return true;
		}

		$currentItems = $this->getTotalItems($items);
		if (($currentItems + $additionalItems) > $maxItems) {
			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Adding %d items would exceed box max items limit of %d (current items: %d)', $additionalItems, $maxItems, $currentItems);
			return false;
		}

		return true;
	}
}
