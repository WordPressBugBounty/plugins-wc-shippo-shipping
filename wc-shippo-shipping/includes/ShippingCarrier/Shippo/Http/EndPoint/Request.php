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

namespace OneTeamSoftware\ShippingCarrier\Shippo\Http\EndPoint;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\AbstractRequest;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\ApiKey;

class Request extends AbstractRequest
{
	/**
	 * returns HTTP headers
	 *
	 * @return array
	 */
	public function getHeaders(): array
	{
		$headers = [];
		$headers['Content-Type'] = 'application/json';
		$headers['SHIPPO-API-VERSION'] = '2018-02-08';
		$headers['Authorization'] = 'ShippoToken ' . (new ApiKey($this->endPoint->getPayload()))->getApiKey();
		$headers['User-Agent'] = 'WC-Shippo-Shipping-Pro/1.0';
		$headers['Accept'] = '*/*';

		return $headers;
	}

	/**
	 * returns HTTP request body (payload)
	 *
	 * @return string
	 */
	public function getBody(): string
	{
		return json_encode($this->endPoint->getPostData());
	}

	/**
	 * returns base URI for the API endpoints
	 *
	 * @return string
	 */
	protected function getBaseUri(): string
	{
		return 'https://api.goshippo.com';
	}
}
