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

namespace OneTeamSoftware\ShippingCarrier\Shippo\EndPoint;

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\AbstractEndPoint;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\OrderPayload as TypeOrderPayload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\OrderPayload;

class GetOrder extends AbstractEndPoint
{
	/**
	 * @var OrderPayload
	 */
	private OrderPayload $orderPayload;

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
	) {
		parent::__construct($textDomain, $types, $logger, $cache, $keyGenerator, $payload);

		$this->orderPayload = new OrderPayload(new TypeOrderPayload($payload));
		$this->createOrderEndPoint = new CreateOrder($textDomain, $types, $logger, $cache, $keyGenerator, $payload);
	}

	/**
	 * returns true when EndPoint can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		return false === empty($this->orderPayload->getOrderNumber());
	}

	/**
	 * returns HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string
	{
		return 'GET';
	}

	/**
	 * return HTTP path
	 *
	 * @return string
	 */
	public function getRoute(): string
	{
		$route = 'orders';

		$url = $this->orderPayload->getNext();
		if (false === empty($url)) {
			$route = preg_replace('^.*orders/', 'orders/', $url);
		}

		return $route;
	}

	/**
	 * returns array with data for HTTP POST
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		return [];
	}

	/**
	 * returns processed response
	 *
	 * @param array $response
	 * @return array
	 */
	public function getResponse(array $response): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'getResponse: %s', print_r($response, true));

		if (empty($response['results']) || false === is_array($response['results'])) {
			return [];
		}

		$this->logger->debug(__FILE__, __LINE__, 'getResponse');

		$orderNumber = $this->orderPayload->getOrderNumber();
		foreach ($response['results'] as $inOrder) {
			$orderResponse = $this->createOrderEndPoint->getResponse($inOrder);

			if (($orderResponse['order']['order_number'] ?? null) === $orderNumber) {
				$this->logger->debug(__FILE__, __LINE__, 'Found requested order');

				return $orderResponse;
			}
		}

		$this->logger->debug(__FILE__, __LINE__, 'Order has not been found');

		return [];
	}
}
