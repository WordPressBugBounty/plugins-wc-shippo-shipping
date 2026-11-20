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

namespace OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId\Parts as BaseParts;

class Parts extends BaseParts
{
	/**
	 * constructor
	 */
	public function __construct()
	{
		parent::__construct([
			'shipment_id',
			'rate_id',
			'transaction_id',
			'carrier_tracking_code',
			'carrier',
			'carrier_id',
			'from_address_id',
			'service',
		]);
	}
}
