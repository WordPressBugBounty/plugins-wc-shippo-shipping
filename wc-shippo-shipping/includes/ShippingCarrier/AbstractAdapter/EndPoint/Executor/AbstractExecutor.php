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

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutorInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

abstract class AbstractExecutor implements ExecutorInterface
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
	 * @var string
	 */
	protected string $endPointName;

	/**
	 * constructor
	 *
	 * @param FeaturesInterface $features
	 * @param TypesInterface $types
	 * @param LoggerInterface $logger
	 * @param RequestExecutorInterface $requestExecutor
	 * @param EndPointFactoryInterface $endPointFactory
	 * @param PayloadFactoryInterface $payloadFactory
	 * @param string $endPointName
	 */
	public function __construct(
		FeaturesInterface $features,
		TypesInterface $types,
		LoggerInterface $logger,
		RequestExecutorInterface $requestExecutor,
		EndPointFactoryInterface $endPointFactory,
		PayloadFactoryInterface $payloadFactory,
		string $endPointName
	) {
		$this->features = $features;
		$this->types = $types;
		$this->logger = $logger;
		$this->requestExecutor = $requestExecutor;
		$this->endPointFactory = $endPointFactory;
		$this->payloadFactory = $payloadFactory;
		$this->endPointName = $endPointName;
	}

	/**
	 * returns endpoint name
	 *
	 * @return string
	 */
	public function getEndPointName(): string
	{
		return $this->endPointName;
	}

	/**
	 * returns true when executor can be used for a given payload
	 *
	 * @param array $data
	 * @return boolean
	 */
	public function canUse(array $data): bool
	{
		return $this->endPointFactory->create($this->endPointName, $this->payloadFactory->create($data))->canUse();
	}
}
