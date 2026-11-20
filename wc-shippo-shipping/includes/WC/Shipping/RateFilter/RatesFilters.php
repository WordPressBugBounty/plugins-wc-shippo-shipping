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

namespace OneTeamSoftware\WC\Shipping\RateFilter;

class RatesFilters implements RatesFilterInterface
{
	/**
	 * @var array<RatesFilterInterface>
	 */
	private array $filters;

	/**
	 * constructor
	 */
	public function __construct()
	{
		$this->filters = [];
	}

	/**
	 * adds rates filter
	 *
	 * @param RatesFilterInterface $filter
	 * @return void
	 */
	public function add(RatesFilterInterface $filter): void
	{
		$this->filters[] = $filter;
	}

	/**
	 * runs specified rates filters over a list of fields
	 *
	 * @param array $rates
	 * @return array
	 */
	public function filter(array $rates): array
	{
		foreach ($this->filters as &$filter) {
			if (empty($rates)) {
				break;
			}

			$rates = $filter->filter($rates);
		}

		return $rates;
	}
}
