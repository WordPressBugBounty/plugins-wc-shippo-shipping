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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\RequestInterface as HttpRequestInterface;

interface RequestInterface extends HttpRequestInterface
{
	/**
	 * constructor
	 *
	 * @param EndPointInterface $endPoint
	 * @param array $extras
	 */
	public function __construct(EndPointInterface $endPoint, array $extras = []);
}
