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

namespace OneTeamSoftware\ShippingCarrier\Shippo;

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\GenericAdapter;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;

class Shippo extends GenericAdapter
{
	/**
	 * constructor
	 *
	 * @param string $textDomain
	 * @param ClientInterface $client
	 * @param LoggerInterface $logger
	 * @param KeyGeneratorInterface $keyGenerator
	 * @param CacheInterface $cache
	 */
	public function __construct(
		string $textDomain,
		ClientInterface $client,
		LoggerInterface $logger,
		KeyGeneratorInterface $keyGenerator,
		CacheInterface $cache
	) {
		parent::__construct(
			$textDomain,
			'Shippo',
			'Shippo',
			$client,
			$logger,
			$keyGenerator,
			$cache
		);
	}
}
