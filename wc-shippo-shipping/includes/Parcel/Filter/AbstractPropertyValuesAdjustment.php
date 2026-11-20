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

abstract class AbstractPropertyValuesAdjustment extends AbstractParcelFilter
{
	/**
	 * @var array
	 */
	protected $propertyFilterValues;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param array $propertyFilterValues
	 */
	public function __construct(LoggerInterface $logger, array $propertyFilterValues)
	{
		parent::__construct($logger);

		$this->propertyFilterValues = $propertyFilterValues;
	}

	/**
	 * returns parcel with some values adjusted
	 *
	 * @param array $parcel
	 * @return array
	 */
	public function filter(array $parcel): array
	{
		foreach ($this->propertyFilterValues as $propertyName => $filterValue) {
			if (isset($parcel[$propertyName]) && is_numeric($parcel[$propertyName])) {
				$this->logger->debug(__FILE__, __LINE__, "Adjust property $propertyName");

				$parcel[$propertyName] = $this->filterPropertyValue($parcel[$propertyName], $filterValue);
			}
		}

		$parcel['volume'] = $this->getVolume($parcel);

		return $parcel;
	}

	/**
	 * filters property value
	 *
	 * @param float $currentValue
	 * @param float $filterValue
	 * @return float
	 */
	abstract protected function filterPropertyValue(float $currentValue, float $filterValue): float;
}
