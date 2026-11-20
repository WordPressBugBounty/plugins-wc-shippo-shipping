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

class ItemBuilder implements BuilderInterface
{
	private DimensionsBuilder $dimensionsBuilder;

	private WeightBuilder $weightBuilder;

	private string $currency;

	/**
	 * constructor
	 *
	 * @param DimensionsBuilder $dimensionsBuilder
	 * @param WeightBuilder $weightBuilder
	 * @param string $currency
	 */
	public function __construct(DimensionsBuilder $dimensionsBuilder, WeightBuilder $weightBuilder, string $currency)
	{
		$this->dimensionsBuilder = $dimensionsBuilder;
		$this->weightBuilder = $weightBuilder;
		$this->currency = $currency;
	}

	/**
	 * returns item
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		if (empty($data['name'])) {
			return [];
		}

		$item = [];
		$item['id'] = $data['id'] ?? '';
		$item['name'] = $data['name'];
		$item['sku'] = $data['sku'] ?? '';
		$item['value'] = $data['value'] ?? 0.0;
		$item['currency'] = $data['currency'] ?? $this->currency;
		$item['origin_country'] = $data['origin_country'] ?? '';
		$item['tariff'] = $data['tariff'] ?? '';
		$item['manufacturer'] = $data['manufacturer'] ?? '';
		$item['manufacturer_name'] = $data['manufacturer_name'] ?? '';
		$item['manufacturer_address1'] = $data['manufacturer_address1'] ?? '';
		$item['manufacturer_address2'] = $data['manufacturer_address2'] ?? '';
		$item['manufacturer_city'] = $data['manufacturer_city'] ?? '';
		$item['manufacturer_province_code'] = $data['manufacturer_province_code'] ?? '';
		$item['manufacturer_postal_code'] = $data['manufacturer_postal_code'] ?? '';
		$item['manufacturer_country_code'] = $data['manufacturer_country_code'] ?? '';
		$item['manufacturer_internal_id'] = $data['manufacturer_internal_id'] ?? '';
		$item['manufacturer_global_id'] = $data['manufacturer_global_id'] ?? '';
		$item['dimensions'] = $this->dimensionsBuilder->build($data);
		$item['weight'] = $this->weightBuilder->build($data);
		$item['quantity'] = $data['quantity'] ?? 1;

		return $item;
	}
}
