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

namespace OneTeamSoftware\ShippingCarrier\Shippo\Type\Builder;

use DmitryRechkin\Converters\EmptyToNull\EmptyToNull;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Address;

class AddressBuilder
{
	/**
	 * @var EmptyToNull
	 */
	private EmptyToNull $emptyToNull;

	/**
	 * construct
	 */
	public function __construct()
	{
		$this->emptyToNull = new EmptyToNull();
	}

	/**
	 * returns address in ShipStation format
	 *
	 * @param Address $address
	 * @return array
	 */
	public function build(Address $address): array
	{
		$addr = [];
		$addr['name'] = $this->emptyToNull->convert($address->getName());
		$addr['company'] = $this->emptyToNull->convert($address->getCompany());
		$addr['street1'] = $this->emptyToNull->convert($address->getAddressLine1());
		$addr['street2'] = $this->emptyToNull->convert($address->getAddressLine2());
		$addr['street3'] = $this->emptyToNull->convert($address->getAddressLine3());
		$addr['city'] = $this->emptyToNull->convert($address->getCity());
		$addr['zip'] = $this->emptyToNull->convert($address->getPostalCode());
		$addr['state'] = $this->emptyToNull->convert($address->getState());
		$addr['country'] = $this->emptyToNull->convert($address->getCountry());
		$addr['email'] = $this->emptyToNull->convert($address->getEmail());
		$addr['phone'] = $this->emptyToNull->convert($address->getPhone());
		$addr['is_residential'] = $address->isResidential();
		$addr['validate'] = $address->isValidateAddress();

		return array_filter($addr);
	}
}
