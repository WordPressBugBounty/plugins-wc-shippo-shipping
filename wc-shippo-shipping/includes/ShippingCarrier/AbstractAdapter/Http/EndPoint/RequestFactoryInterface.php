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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointInterface;

interface RequestFactoryInterface
{
	/**
	 * returns an instance of a request or null when can't find any
	 *
	 * @param EndPointInterface $endPoint
	 * @param array $extras
	 * @return RequestInterface
	 */
	public function create(EndPointInterface $endPoint, array $extras = []): ?RequestInterface;
}
