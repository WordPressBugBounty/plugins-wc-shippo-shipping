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

class CompletedStatuses extends Collection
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
				'DELIVERED' => __('Delivered', $textDomain),
				'RETURNED' => __('Returned', $textDomain),
				'FAILURE' => __('Failure', $textDomain),
			]
		);
	}
}
