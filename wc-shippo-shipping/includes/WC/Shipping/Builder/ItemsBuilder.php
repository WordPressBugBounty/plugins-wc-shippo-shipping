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

namespace OneTeamSoftware\WC\Shipping\Builder;

class ItemsBuilder implements BuilderInterface
{
	private ItemBuilder $itemBuilder;

	/**
	 * constructor
	 *
	 * @param ItemBuilder $itemBuilder
	 */
	public function __construct(ItemBuilder $itemBuilder)
	{
		$this->itemBuilder = $itemBuilder;
	}

	/**
	 * returns item
	 *
	 * @param array $inItems
	 * @return array
	 */
	public function build(array $inItems): array
	{
		$items = [];

		foreach ($inItems as $inItem) {
			$item = $this->itemBuilder->build((array)($inItem ?? []));
			if (false === empty($item)) {
				$items[] = $item;
			}
		}

		return $items;
	}
}
