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

class BulkPacker implements BulkPackerInterface
{
	/**
	 * @var LoggerInterface
	 */
	protected $logger;

	/**
	 * @var PackerInterface
	 */
	protected $packer;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param PackerInterface $packer
	 */
	public function __construct(LoggerInterface $logger, PackerInterface $packer)
	{
		$this->logger = $logger;
		$this->packer = $packer;
	}

	/**
	 * sets boxes
	 *
	 * @param array $boxes
	 * @return void
	 */
	public function setBoxes(array $boxes): void
	{
		$this->packer->setBoxes($boxes);
	}

	/**
	 * packs given items and returns array of parcels' data
	 *
	 * @param array $items
	 * @return array
	 */
	public function pack(array $items): array
	{
		if (empty($items)) {
			return [];
		}

		$this->logger->debug(__FILE__, __LINE__, 'pack, items: %s', print_r($items, true));

		$this->packer->restart();

		foreach ($items as $item) {
			$itemObject = null;
			$quantity = 1;
			if (is_array($item)) {
				$itemObject = new Item($item);
				$quantity = intval($item['quantity'] ?? 1);
			} elseif ($item instanceof Item) {
				$itemObject = $item;
			}

			if (isset($itemObject)) {
				$this->packer->addItem($itemObject, $quantity);
			}
		}

		return $this->getParcelsAsArray($this->packer->getParcels());
	}

	/**
	 * converts a list of parcels to array
	 *
	 * @param array $parcels
	 * @return array
	 */
	protected function getParcelsAsArray(array $parcels): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'getParcelsAsArray ');

		$parcelsData = [];

		foreach ($parcels as $parcel) {
			$parcelsData[] = $parcel->toArray();
		}

		return $parcelsData;
	}
}
