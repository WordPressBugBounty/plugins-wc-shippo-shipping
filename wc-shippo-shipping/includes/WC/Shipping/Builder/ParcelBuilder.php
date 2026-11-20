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

class ParcelBuilder implements BuilderInterface
{
	private DimensionsBuilder $dimensionsBuilder;

	private WeightBuilder $weightBuilder;

	private ItemsBuilder $itemsBuilder;

	private ItemsAlterer $itemsAlterer;

	private string $currency;

	/**
	 * constructor
	 *
	 * @param DimensionsBuilder $dimensionsBuilder
	 * @param WeightBuilder $weightBuilder
	 * @param ItemsBuilder $itemsBuilder
	 * @param ItemsAlterer $itemsAlterer
	 * @param string $currency
	 */
	public function __construct(
		DimensionsBuilder $dimensionsBuilder,
		WeightBuilder $weightBuilder,
		ItemsBuilder $itemsBuilder,
		ItemsAlterer $itemsAlterer,
		string $currency
	) {
		$this->dimensionsBuilder = $dimensionsBuilder;
		$this->weightBuilder = $weightBuilder;
		$this->itemsBuilder = $itemsBuilder;
		$this->itemsAlterer = $itemsAlterer;
		$this->currency = $currency;
	}

	/**
	 * returns parcel array
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		if (empty($data['weight'])) {
			return [];
		}

		$parcel = [];
		$parcel['type'] = $data['type'] ?? '';
		$parcel['dimensions'] = $this->dimensionsBuilder->build($data);
		$parcel['weight'] = $this->weightBuilder->build($data);

		// Build items from items array if it exists, otherwise preserve empty array
		$parcel['items'] = $this->itemsBuilder->build(
			$this->itemsAlterer->alter($data['items'] ?? [], $data)
		);

		// Freight class is a PRO/freight-only concept: it is stamped only when the packer
		// actually computed it (the AddFreightClass filter, which ships in php-parcel-pro).
		// The free packer never runs that filter, so free parcels carry no freight_class.
		if (isset($data['freightClass'])) {
			$parcel['freight_class'] = $data['freightClass'];
		}
		$parcel['value'] = $data['value'] ?? 0.0;
		$parcel['currency'] = $data['currency'] ?? $this->currency;

		return $parcel;
	}
}
