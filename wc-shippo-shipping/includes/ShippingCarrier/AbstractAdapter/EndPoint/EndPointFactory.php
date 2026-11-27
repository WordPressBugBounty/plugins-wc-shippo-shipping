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
use OneTeamSoftware\ClassNameFinder\ClassNameFinder;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

class EndPointFactory implements EndPointFactoryInterface
{
	/**
	 * @var string
	 */
	private string $textDomain;

	/**
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * @var TypesInterface
	 */
	private TypesInterface $types;

	/**
	 * @var KeyGeneratorInterface
	 */
	private KeyGeneratorInterface $keyGenerator;

	/**
	 * @var CacheInterface
	 */
	private CacheInterface $cache;

	/**
	 * @var ClassNameFinder
	 */
	private ClassNameFinder $classNameFinder;

	/**
	 * constructor
	 *
	 * @param string $textDomain
	 * @param TypesInterface $types
	 * @param LoggerInterface $logger
	 * @param CacheInterface $cache
	 * @param KeyGeneratorInterface $keyGenerator
	 * @param ClassNameFinder $classNameFinder
	 */
	public function __construct(
		string $textDomain,
		TypesInterface $types,
		LoggerInterface $logger,
		CacheInterface $cache,
		KeyGeneratorInterface $keyGenerator,
		ClassNameFinder $classNameFinder
	) {
		$this->textDomain = $textDomain;
		$this->types = $types;
		$this->logger = $logger;
		$this->keyGenerator = $keyGenerator;
		$this->cache = $cache;
		$this->classNameFinder = $classNameFinder;
	}

	/**
	 * return end point for a given method and parameters
	 *
	 * @param string $endPointName
	 * @param Payload $payload
	 * @return EndPointInterface
	 */
	public function create(string $endPointName, Payload $payload): EndPointInterface
	{
		$endPointName = ucfirst($endPointName);

		$this->logger->debug(__FILE__, __LINE__, 'create, endPointName: ' . $endPointName);

		$endPoint = null;
		$endPointClassName = $this->classNameFinder->find('EndPoint\\' . $endPointName, NotFoundEndPoint::class);

		$this->logger->debug(__FILE__, __LINE__, 'EndPoint class name: ' . $endPointClassName);

		$endPoint = new $endPointClassName(
			$this->textDomain,
			$this->types,
			$this->logger,
			$this->cache,
			$this->keyGenerator,
			$payload
		);

		return $endPoint;
	}
}
