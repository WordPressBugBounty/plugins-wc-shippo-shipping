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

class RateMetaDataBuilder
{
	private string $service;

	/**
	 * @var mixed[]
	 */
	private array $parcel;

	/**
	 * constructor
	 */
	public function __construct()
	{
		$this->service = '';
		$this->parcel = [];
	}

	/**
	 * sets services and returns itself
	 *
	 * @param string $service
	 * @return RateMetaDataBuilder
	 */
	public function withService(string $service): RateMetaDataBuilder
	{
		$this->service = $service;
		return $this;
	}

	/**
	 * sets parcel and returns itself
	 *
	 * @param array $parcel
	 * @return RateMetaDataBuilder
	 */
	public function withParcel(array $parcel): RateMetaDataBuilder
	{
		$this->parcel = $parcel;
		return $this;
	}

	/**
	 * returns rate's meta data
	 *
	 * @return array
	 */
	public function build(): array
	{
		$metaData = [];

		if (false === empty($this->service)) {
			$metaData['service'] = $this->service;
		}

		if (isset($this->parcel['seller_id'])) {
			$metaData['seller_id'] = $this->parcel['seller_id'];
		}

		if (isset($this->parcel['vendor_id'])) {
			$metaData['vendor_id'] = $this->parcel['vendor_id'];
		}

		if (false === empty($this->parcel)) {
			$metaData['parcels'] = [$this->parcel,];
		}

		return $metaData;
	}
}
