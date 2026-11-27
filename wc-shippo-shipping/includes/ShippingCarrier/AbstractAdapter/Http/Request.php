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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http;

class Request implements RequestInterface
{
	/**
	 * @var string
	 */
	protected string $method;

	/**
	 * @var string
	 */
	protected string $uri;

	/**
	 * @var array<mixed>
	 */
	protected array $headers;

	/**
	 * @var string
	 */
	protected string $body;

	/**
	 * constructor
	 *
	 * @param string $method
	 * @param string $uri
	 * @param array $headers
	 * @param string $body
	 */
	public function __construct(string $method, string $uri, array $headers = [], string $body = '')
	{
		$this->method = strtoupper($method);
		$this->uri = $uri;
		$this->headers = $headers;
		$this->body = $body;
	}

	/**
	 * returns upper cased HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string
	{
		return $this->method;
	}

	/**
	 * returns HTTP request URI
	 *
	 * @return string
	 */
	public function getUri(): string
	{
		return $this->uri;
	}

	/**
	 * returns HTTP headers
	 *
	 * @return array
	 */
	public function getHeaders(): array
	{
		return $this->headers;
	}

	/**
	 * returns HTTP request body for POST request
	 *
	 * @return string
	 */
	public function getBody(): string
	{
		return $this->body;
	}
}
