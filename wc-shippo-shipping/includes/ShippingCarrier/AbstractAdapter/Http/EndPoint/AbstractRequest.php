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

abstract class AbstractRequest implements RequestInterface
{
	/**
	 * @var array<mixed>
	 */
	protected array $extras;

	/**
	 * @var EndPointInterface
	 */
	protected EndPointInterface $endPoint;

	/**
	 * constructor
	 *
	 * @param EndPointInterface $endPoint
	 * @param array $extras
	 */
	public function __construct(EndPointInterface $endPoint, array $extras = [])
	{
		$this->endPoint = $endPoint;
		$this->extras = $extras;
	}

	/**
	 * returns upper cased HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string
	{
		return strtoupper($this->endPoint->getMethod());
	}

	/**
	 * returns HTTP request URI
	 *
	 * @return string
	 */
	public function getUri(): string
	{
		return $this->getBaseUri() . '/' . $this->endPoint->getRoute();
	}

	/**
	 * returns HTTP headers
	 *
	 * @return array
	 */
	abstract public function getHeaders(): array;

	/**
	 * returns HTTP request body for POST request
	 *
	 * @return string
	 */
	abstract public function getBody(): string;

	/**
	 * returns base URI
	 *
	 * @return string
	 */
	abstract protected function getBaseUri(): string;
}
