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

class ParcelsFilters extends AbstractParcelsFilter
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
	 * @param ParcelsFilterInterface $filter
	 * @return void
	 */
	public function addFilter(ParcelsFilterInterface $filter): void
	{
		$this->filters[get_class($filter)] = $filter;
	}

	/**
	 * apply a list of filters to a given parcel
	 *
	 * @param array $parcels
	 * @return array
	 */
	public function filter(array $parcels): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'filter, parcels before: %s', print_r($parcels, true));

		foreach ($this->filters as &$filter) {
			$parcels = $filter->filter($parcels);
		}

		$this->logger->debug(__FILE__, __LINE__, 'filter, parcels after: %s', print_r($parcels, true));

		return $parcels;
	}
}
