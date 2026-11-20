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

class RateFilters implements RatesFilterInterface
{
	/**
	 * @var array<RateFilterInterface>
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
	 * adds rate filter
	 *
	 * @param RateFilterInterface $filter
	 * @return void
	 */
	public function add(RateFilterInterface $filter): void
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
		$newRates = [];
		foreach ($rates as $key => $rate) {
			$newRate = $this->applyFilters($rate);
			if (false === empty($newRate)) {
				$newRates[$key] = $newRate;
			}
		}

		return $newRates;
	}

	/**
	 * applies filters
	 *
	 * @param array $rate
	 * @return array
	 */
	private function applyFilters(array $rate): array
	{
		foreach ($this->filters as &$filter) {
			if (empty($rate)) {
				break;
			}

			$rate = $filter->filter($rate);
		}

		return $rate;
	}
}
