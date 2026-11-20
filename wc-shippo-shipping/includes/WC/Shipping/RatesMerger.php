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

namespace OneTeamSoftware\WC\Shipping;

class RatesMerger
{
	/**
	 * merges two lists of rates into one
	 *
	 * @param array $toRates
	 * @param array $fromRates
	 * @return array
	 */
	public function merge(array $toRates, array $fromRates): array
	{
		$services = array_intersect(array_keys($toRates), array_keys($fromRates));

		$newRates = [];
		foreach ($services as $service) {
			$newRates[$service] = $this->mergeRate($toRates[$service], $fromRates[$service]);
		}

		return $newRates;
	}

	/**
	 * merges two rates into one
	 *
	 * @param array $toRate
	 * @param array $fromRate
	 * @return array
	 */
	private function mergeRate(array $toRate, array $fromRate): array
	{
		$toRate = $this->addRateCosts($toRate, $fromRate);
		$toRate = $this->mergeRateMetaDataParcels($toRate, $fromRate);

		return $toRate;
	}

	/**
	 * merges rate meta data parcels
	 *
	 * @param array $toRate
	 * @param array $fromRate
	 * @return array
	 */
	private function mergeRateMetaDataParcels(array $toRate, array $fromRate): array
	{
		if (empty($toRate['meta_data']['parcels']) && empty($fromRate['meta_data']['parcels'])) {
			return $toRate;
		}

		$toRate['meta_data']['parcels'] = array_merge(
			($toRate['meta_data']['parcels'] ?? []),
			($fromRate['meta_data']['parcels'] ?? [])
		);

		return $toRate;
	}

	/**
	 * adds rate costs
	 *
	 * @param array $toRate
	 * @param array $fromRate
	 * @return array
	 */
	private function addRateCosts(array $toRate, array $fromRate): array
	{
		$toRate['cost'] = ($toRate['cost'] ?? 0) + ($fromRate['cost'] ?? 0);

		return $toRate;
	}
}
