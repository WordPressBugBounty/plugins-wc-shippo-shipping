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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;

interface EndPointFactoryInterface
{
	/**
	 * return end point for a given method and parameters
	 *
	 * @param string $methodName
	 * @param Payload $payload
	 * @return EndPointInterface
	 */
	public function create(string $methodName, Payload $payload): EndPointInterface;
}
