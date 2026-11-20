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

use OneTeamSoftware\ClassNameFinder\ClassNameFinder;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutorInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

class ExecutorFactory implements ExecutorFactoryInterface
{
	/**
	 * @var LoggerInterface
	 */
	protected $logger;

	/**
	 * @var RequestExecutorInterface
	 */
	protected $requestExecutor;

	/**
	 * @var EndPointFactoryInterface
	 */
	protected $endPointFactory;

	/**
	 * @var PayloadFactoryInterface
	 */
	protected $payloadFactory;

	/**
	 * @var FeaturesInterface
	 */
	protected $features;

	/**
	 * @var TypesInterface
	 */
	protected $types;

	/**
	 * @var ClassNameFinder
	 */
	protected $classNameFinder;

	/**
	 * @var array<string,ExecutorInterface>
	 */
	protected $instances;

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
	 */
	public function __construct(
		FeaturesInterface $features,
		TypesInterface $types,
		LoggerInterface $logger,
		RequestExecutorInterface $requestExecutor,
		EndPointFactoryInterface $endPointFactory,
		PayloadFactoryInterface $payloadFactory,
		ClassNameFinder $classNameFinder
	) {
		$this->features = $features;
		$this->types = $types;
		$this->logger = $logger;
		$this->requestExecutor = $requestExecutor;
		$this->endPointFactory = $endPointFactory;
		$this->payloadFactory = $payloadFactory;
		$this->classNameFinder = $classNameFinder;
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

		$executor = new $executorClassName(
			$this->features,
			$this->types,
			$this->logger,
			$this->requestExecutor,
			$this->endPointFactory,
			$this->payloadFactory,
			$endPointName
		);

		$this->instances[$endPointName] = $executor;

		return $executor;
	}
}
