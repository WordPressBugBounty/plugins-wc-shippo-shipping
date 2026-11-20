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

namespace OneTeamSoftware\WC\Parcel;

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\WC\Parcel\ItemFilter\AnyProduct;
use OneTeamSoftware\WC\Parcel\ItemFilter\ItemFilterInterface;

/**
 * Rule-free base: converts a shipping package into parcel items with an empty
 * allowedBoxNames list. The box-matching variant lives in php-wc-parcel-pro
 * (PackageContentsToItemsPro), which overrides getAllowedBoxNamesForItem() only.
 * Keeping this base rule-free is what lets the slim package drop php-wc-rule.
 */
class PackageContentsToItems
{
	/**
	 * @var LoggerInterface
	 */
	protected $logger;

	/**
	 * @var ProductToItem
	 */
	protected $productToItem;

	/**
	 * @var array
	 */
	protected $itemParents;

	/**
	 * @var array
	 */
	protected $packageItemParents;

	/**
	 * @var ItemFilterInterface
	 */
	protected $itemFilter;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param ProductToItem $productToItem
	 * @param ItemFilterInterface $itemFilter
	 */
	public function __construct(
		LoggerInterface $logger,
		ProductToItem $productToItem,
		?ItemFilterInterface $itemFilter = null
	) {
		$this->logger = $logger;
		$this->productToItem = $productToItem;
		$this->itemParents = [];
		$this->itemFilter = $itemFilter ?? new AnyProduct();
	}

	/**
	 * converts shipping package to parcel items
	 *
	 * @param array $packageContents
	 * @return array
	 */
	public function getItems(array &$packageContents): array
	{
		$this->itemParents = [];

		$items = [];

		foreach ($packageContents as $packageItemId => $packageItem) {
			$this->addItemToList((string)$packageItemId, $packageItem, $items);
		}

		return $items;
	}

	/**
	 * adds item to the list
	 *
	 * @param string $packageItemId
	 * @param array $packageItem
	 * @param array $items
	 * @return void
	 */
	protected function addItemToList(string $packageItemId, array $packageItem, array &$items): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'Adding item %s to list', $packageItemId);

		$product = $packageItem['data'] ?? null;
		if (false === $this->itemFilter->canUse($packageItem)) {
			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Item: %s, Product ID: %s, Name: %s is not acceptable', $packageItemId, $product->get_id(), $product->get_name());
			return;
		}

		if (isset($this->itemParents[$packageItemId])) {
			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Item: %s, Product ID: %s, Name: %s is a child of another product', $packageItemId, $product->get_id(), $product->get_name());
			return;
		}

		$this->setItemParents((string)$packageItemId, $packageItem);

		$item = $this->productToItem->getItem($product)->toArray();
		$item['quantity'] = $packageItem['quantity'] ?? 1;
		$item['allowedBoxNames'] = $this->getAllowedBoxNamesForItem($packageItem);

		$packageItemId = $item['id'] ?? $packageItemId;

		if (isset($items[$packageItemId]['quantity'])) {
			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Item: %s, Product ID: %s, Name: %s is already in the list', $packageItemId, $product->get_id(), $product->get_name());

			$items[$packageItemId]['quantity'] += $item['quantity'];

			return;
		}

		$items[$packageItemId] = $item;
	}

	/**
	 * returns a list of box names allowed for an item
	 *
	 * Rule-free base: no box rules, so no box is matched. The PRO subclass
	 * (PackageContentsToItemsPro) overrides this to run boxRules->match().
	 *
	 * @param array $packageItem
	 * @return array
	 */
	protected function getAllowedBoxNamesForItem(array $packageItem): array
	{
		return [];
	}

	/**
	 * returns a list of children item IDs
	 *
	 * @param array $packageItem
	 * @return array
	 */
	protected function getChildrenItemIds(array $packageItem): array
	{
		$childrenItemIds = [];

		if (!empty($packageItem['bundled_items']) && is_array($packageItem['bundled_items'])) {
			$childrenItemIds = $packageItem['bundled_items'];
		} elseif (!empty($packageItem['composite_children']) && is_array($packageItem['composite_children'])) {
			$childrenItemIds = $packageItem['composite_children'];
		}

		return $childrenItemIds;
	}

	/**
	 * sets item paretns
	 *
	 * @param string $packageItemId
	 * @param array $packageItem
	 * @return void
	 */
	protected function setItemParents(string $packageItemId, array $packageItem): void
	{
		$childrenItemIds = $this->getChildrenItemIds($packageItem);
		if (!empty($childrenItemIds)) {
			$this->logger->debug(__FILE__, __LINE__, "Found a product (item: $packageItemId) with children");

			foreach ($childrenItemIds as $childItemId) {
				$this->itemParents[$childItemId] = $packageItemId;
			}
		}
	}
}
