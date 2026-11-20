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

namespace OneTeamSoftware\Parcel\Filter;

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Parcel\Parcel;

class ParcelFilters extends AbstractParcelsFilter
{
	/**
	 * @var array
	 */
	protected $filters;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		parent::__construct($logger);

		$this->filters = [];
	}

	/**
	 * adds filter to the list of filters that will be called
	 *
	 * @param ParcelFilterInterface $filter
	 * @return void
	 */
	public function addFilter(ParcelFilterInterface $filter): void
	{
		$this->filters[get_class($filter)] = $filter;
	}

	/**
	 * filters given parcels
	 *
	 * @param array $parcels
	 * @return array
	 */
	public function filter(array $parcels): array
	{
		if (empty($parcels)) {
			return [];
		}

		$this->logger->debug(__FILE__, __LINE__, 'filter, parcels before: %s', print_r($parcels, true));

		foreach ($parcels as $idx => $parcel) {
			if ($parcel instanceof Parcel) {
				$parcel = $parcel->toArray();
			}
			if (!is_array($parcel)) {
				continue;
			}

			$parcel = $this->filterParcel($parcel);
			if (empty($parcel)) {
				unset($parcels[$idx]);
			} else {
				$parcels[$idx] = $parcel;
			}
		}

		$this->logger->debug(__FILE__, __LINE__, 'filter, parcels after: %s', print_r($parcels, true));

		return $parcels;
	}

	/**
	 * filters parcel with registered filters
	 *
	 * @param array $parcel
	 * @return array
	 */
	protected function filterParcel(array $parcel): array
	{
		foreach ($this->filters as &$filter) {
			if (!empty($parcel) && is_array($parcel)) {
				$parcel = $filter->filter($parcel);
			}
		}

		return $parcel;
	}
}
