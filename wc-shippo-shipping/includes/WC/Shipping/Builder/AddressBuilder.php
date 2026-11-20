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

class AddressBuilder implements BuilderInterface
{
	/**
	 * returns address array
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		if ((empty($data['name']) && empty($data['company'])) || empty($data['country'])) {
			return [];
		}

		$address = [];
		$address['validate_address'] = filter_var($data['validate_address'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$address['name'] = $data['name'] ?? null;
		$address['company'] = $data['company'] ?? null;
		$address['phone'] = $data['phone'] ?? null;
		$address['email'] = $data['email'] ?? null;
		$address['country'] = $data['country'] ?? null;
		$address['state'] = $data['state'] ?? null;
		$address['postal_code'] = $data['postcode'] ?? null;
		$address['city'] = $data['city'] ?? null;
		$address['address_line_1'] = $data['address'] ?? null;
		$address['address_line_2'] = $data['address_2'] ?? null;
		$address['address_line_3'] = null;

		return $address;
	}
}
