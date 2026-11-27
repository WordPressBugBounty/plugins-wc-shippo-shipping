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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor;

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\ClassNameFinder\ClassNameFinder;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutorInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;

class ExecutorFactory implements ExecutorFactoryInterface
{
	/**
	 * @var LoggerInterface
	 */
	protected LoggerInterface $logger;

	/**
	 * @var RequestExecutorInterface
	 */
	protected RequestExecutorInterface $requestExecutor;

	/**
	 * @var EndPointFactoryInterface
	 */
	protected EndPointFactoryInterface $endPointFactory;

	/**
	 * @var PayloadFactoryInterface
	 */
	protected PayloadFactoryInterface $payloadFactory;

	/**
	 * @var FeaturesInterface
	 */
	protected FeaturesInterface $features;

	/**
	 * @var TypesInterface
	 */
	protected TypesInterface $types;

	/**
	 * @var ClassNameFinder
	 */
	protected ClassNameFinder $classNameFinder;

	/**
	 * @var array<string,ExecutorInterface>
	 */
	protected array $instances;

	/**
	 * Optional cache injected into executors that need it (e.g. FedEx OAuth
	 * token caching). Null means no caching (backwards-compatible default).
	 *
	 * @var CacheInterface|null
	 */
	private ?CacheInterface $cache = null;

	/**
	 * returns an instance of an executor for a given endpoint
	 *
	 * @param FeaturesInterface $features
	 * @param TypesInterface $types
	 * @param LoggerInterface $logger
	 * @param RequestExecutorInterface $requestExecutor
	 * @param EndPointFactoryInterface $endPointFactory
	 * @param PayloadFactoryInterface $payloadFactory
	 * @param ClassNameFinder $classNameFinder
	 * @param CacheInterface|null $cache Optional cache for executors that cache tokens/responses
	 */
	public function __construct(
		FeaturesInterface $features,
		TypesInterface $types,
		LoggerInterface $logger,
		RequestExecutorInterface $requestExecutor,
		EndPointFactoryInterface $endPointFactory,
		PayloadFactoryInterface $payloadFactory,
		ClassNameFinder $classNameFinder,
		?CacheInterface $cache = null
	) {
		$this->features = $features;
		$this->types = $types;
		$this->logger = $logger;
		$this->requestExecutor = $requestExecutor;
		$this->endPointFactory = $endPointFactory;
		$this->payloadFactory = $payloadFactory;
		$this->classNameFinder = $classNameFinder;
		$this->cache = $cache;
		$this->instances = [];
	}

	/**
	 * returns an instance of an executor for a given endpoint name
	 *
	 * @param string $endPointName
	 * @return ExecutorInterface
	 */
	public function create(string $endPointName): ExecutorInterface
	{
		$endPointName = ucfirst($endPointName);
		if (isset($this->instances[$endPointName])) {
			return $this->instances[$endPointName];
		}

		$executorClassName = $this->classNameFinder->find('EndPoint\\Executor\\' . $endPointName . 'Executor');
		if (empty($executorClassName)) {
			$executorClassName = $this->classNameFinder->find('EndPoint\\Executor\\Executor', Executor::class);
		}

		// Build the base constructor arguments shared by all executors
		// (AbstractExecutor signature).
		$constructorArguments = [
			$this->features,
			$this->types,
			$this->logger,
			$this->requestExecutor,
			$this->endPointFactory,
			$this->payloadFactory,
			$endPointName,
		];

		// Only append the optional cache argument when the concrete executor's
		// constructor declares an additional (optional) cache parameter. This
		// keeps backwards compatibility with executors that only accept the
		// base 7-parameter AbstractExecutor signature.
		if ($this->cache !== null && $this->constructorAcceptsCache($executorClassName)) {
			$constructorArguments[] = $this->cache;
		}

		$executor = new $executorClassName(...$constructorArguments);

		$this->instances[$endPointName] = $executor;

		return $executor;
	}

	/**
	 * Returns true when the given executor class declares an 8th constructor
	 * parameter typed as CacheInterface (used to inject the OAuth token cache
	 * into carriers like FedEx without breaking executors that do not accept it).
	 *
	 * @param string $executorClassName Fully-qualified executor class name
	 * @return bool
	 */
	private function constructorAcceptsCache(string $executorClassName): bool
	{
		try {
			$reflectionMethod = new ReflectionMethod($executorClassName, '__construct');
		} catch (ReflectionException $reflectionException) {
			return false;
		}

		$parameters = $reflectionMethod->getParameters();
		if (count($parameters) <= 7) {
			return false;
		}

		$cacheParameter = $parameters[7];
		$parameterType = $cacheParameter->getType();
		if ($parameterType === null) {
			return false;
		}

		$typeName = $parameterType instanceof ReflectionNamedType
			? $parameterType->getName()
			: (string) $parameterType;

		return $typeName === CacheInterface::class
			|| is_a($typeName, CacheInterface::class, true);
	}
}
