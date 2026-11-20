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

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

interface EndPointInterface
{
	/**
	 * constructor
	 *
	 * @param string $textDomain
	 * @param TypesInterface $types
	 * @param LoggerInterface $logger
	 * @param CacheInterface $cache
	 * @param KeyGeneratorInterface $keyGenerator
	 * @param Payload $payload
	 */
	public function __construct(
		string $textDomain,
		TypesInterface $types,
		LoggerInterface $logger,
		CacheInterface $cache,
		KeyGeneratorInterface $keyGenerator,
		Payload $payload
	);

	/**
	 * returns reference to payload
	 *
	 * @return Payload
	 */
	public function getPayload(): Payload;

	/**
	 * returns true when EndPoint can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool;

	/**
	 * returns HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string;

	/**
	 * return HTTP path
	 *
	 * @return string
	 */
	public function getRoute(): string;

	/**
	 * returns array with data for HTTP POST
	 *
	 * @return array
	 */
	public function getPostData(): array;

	/**
	 * returns processed response
	 *
	 * @param array $response
	 * @return array
	 */
	public function getResponse(array $response): array;
}
