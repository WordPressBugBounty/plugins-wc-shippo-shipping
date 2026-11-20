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

namespace OneTeamSoftware\ShippingCarrier\Shippo\Type;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Collection;

class Statuses extends Collection
{
	/**
	 * constructor
	 *
	 * @param string $textDomain
	 */
	public function __construct(string $textDomain)
	{
		parent::__construct(
			[
				'PRE_TRANSIT' => __('Pre-Transit', $textDomain),
				'TRANSIT' => __('In Transit', $textDomain),
				'DELIVERED' => __('Delivered', $textDomain),
				'RETURNED' => __('Returned to Sender', $textDomain),
				'FAILURE' => __('Exception', $textDomain),
				'UNKNOWN' => __('Shipping Label Created', $textDomain),
				'REFUNDED' => __('Refund Requested', $textDomain),
			]
		);
	}
}
