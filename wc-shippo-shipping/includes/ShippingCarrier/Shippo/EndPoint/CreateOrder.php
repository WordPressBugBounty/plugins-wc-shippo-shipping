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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId\StringBuilder;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\OrderPayload as TypeOrderPayload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId\Parts;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\OrderPayload;
use OneTeamSoftware\UnitConverter\WeightConverter;

class CreateOrder extends AbstractEndPoint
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
		return 'POST';
	}

	/**
	 * return HTTP path
	 *
	 * @return string
	 */
	public function getRoute(): string
	{
		return 'orders';
	}

	/**
	 * returns array with data for HTTP POST
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		$data = [];
		$data['order_number'] = $this->orderPayload->getOrderNumber();
		$data['order_status'] = $this->orderPayload->getOrderStatus();
		$data['placed_at'] = $this->orderPayload->getPlacedAt();
		$data['to_address'] = $this->orderPayload->getAddressTo();
		$data['from_address'] = $this->orderPayload->getAddressFrom();
		$data['line_items'] = $this->orderPayload->getLineItems();
		$data['shipping_cost'] = $this->orderPayload->getShippingCost();
		$data['shipping_cost_currency'] = $this->orderPayload->getCurrency();
		$data['shipping_method'] = $this->orderPayload->getServiceName();
		$data['total_price'] = $this->orderPayload->getTotalPrice();
		$data['total_tax'] = $this->orderPayload->getTotalTax();
		$data['currency'] = $this->orderPayload->getCurrency();
		$data['weight'] = $this->orderPayload->getOrderWeight()->getWeight();
		$data['weight_unit'] = $this->orderPayload->getOrderWeight()->getWeightUnit();
		$data['notes'] = $this->orderPayload->getNotes();

		$this->logger->debug(__FILE__, __LINE__, 'getPostData: %s', print_r($data, true));

		return array_filter($data);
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

		$newResponse = [];
		$order = $this->getOrder($response);
		if (false === empty($order)) {
			$newResponse['order'] = $order;
		}

		$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

		return $newResponse;
	}

	/**
	 * returns order
	 *
	 * @param array $inOrder
	 * @return array
	 */
	private function getOrder(array $inOrder): array
	{
		if (empty($inOrder['object_id'])) {
			return [];
		}

		$order = [];
		$order['external_order_id'] = $inOrder['object_id'];
		$order['order_number'] = $inOrder['order_number'];
		$order['order_status'] = $this->getOrderStatus($inOrder['order_status'] ?? '');
		$order['order_created_at'] = $inOrder['placed_at'];
		$order['origin'] = $this->getAddress($inOrder['from_address'] ?? []);
		$order['destination'] = $this->getAddress($inOrder['to_address'] ?? []);
		$order['billing'] = $order['destination'];
		$order['service'] = $this->getService($inOrder['shipping_method'] ?? '');
		$order['currency'] = $inOrder['currency'] ?? $this->types->getCurrencies()->getDefaultKey();
		$order['order_items'] = $this->getOrderItems($inOrder['line_items'] ?? []);
		$order['order_shipping_total'] = floatval($inOrder['shipping_cost'] ?? 0);
		$order['order_total_tax'] = floatval($inOrder['total_tax'] ?? 0);
		$order['order_total'] = floatval($inOrder['total_price'] ?? 0) - $order['order_total_tax'];
		$order['order_payment_method'] = null;
		$order['order_internal_notes'] = [];
		$order['order_customer_notes'] = $inOrder['notes'] ?? '';
		$order['order_coupon_codes'] = [];
		$order['order_custom_fields'] = [];
		$order['order_weight'] = $this->getWeight($inOrder);
		$order['order_dimensions'] = [];
		$order['shipment_ids'] = $this->getShipmentIds($inOrder);

		return $order;
	}

	/**
	 * returns service
	 *
	 * @param string $serviceName
	 * @return string
	 */
	private function getService(string $serviceName): string
	{
		return $this->types->getServices()->getKey($serviceName);
	}

	/**
	 * returns shipment ids
	 *
	 * @param array $inOrder
	 * @return array
	 */
	private function getShipmentIds(array $inOrder): array
	{
		$shipmentIds = [];

		foreach (($inOrder['transactions'] ?? []) as $transaction) {
			$shipmentId = $this->getShipmentId($transaction);
			if (false === empty($shipmentId)) {
				$shipmentIds[] = $shipmentId;
			}
		}

		return $shipmentIds;
	}

	/**
	 * returns shipment id for a given transaction
	 *
	 * @param array $inTransaction
	 * @return string
	 */
	private function getShipmentId(array $inTransaction): string
	{
		if (empty($inTransaction['object_id']) && ($inTransaction['object_status'] ?? '') !== 'SUCCESS') {
			return '';
		}

		$shipmentIdParts = [];
		$shipmentIdParts['transaction_id'] = $inTransaction['object_id'];

		return (new StringBuilder(new Parts()))->build($shipmentIdParts);
	}

	/**
	 * return order status
	 *
	 * @param string $inStatus
	 * @return string
	 */
	private function getOrderStatus(string $inStatus): string
	{
		return $this->types->getOrderStatuses()->getKey($inStatus);
	}

	/**
	 * returns address
	 *
	 * @param array $inAddr
	 * @return array
	 */
	private function getAddress(array $inAddr): array
	{
		$addressFieldsMap = [
			'name' => 'name',
			'company' => 'company',
			'street1' => 'address',
			'street2' => 'address_2',
			'city' => 'city',
			'state' => 'state',
			'zip' => 'postcode',
			'country' => 'country',
			'phone' => 'phone',
			'email' => 'email'
		];

		$addr = [];
		foreach ($addressFieldsMap as $fromKey => $toKey) {
			if (false === empty($inAddr[$fromKey])) {
				$addr[$toKey] = $inAddr[$fromKey];
			}
		}

		return $addr;
	}

	/**
	 * returns order items
	 *
	 * @param array $inOrderItems
	 * @return array
	 */
	private function getOrderItems(array $inOrderItems): array
	{
		$orderItems = [];
		foreach ($inOrderItems as $inOrderItem) {
			$orderItems[] = $this->getOrderItem($inOrderItem);
		}

		return $orderItems;
	}

	/**
	 * returns order item
	 *
	 * @param array $inOrderItem
	 * @return array
	 */
	private function getOrderItem(array $inOrderItem): array
	{
		$orderItem = [];
		$orderItem['sku'] = $inOrderItem['sku'];
		$orderItem['name'] = $inOrderItem['title'];
		$orderItem['quantity'] = intval($inOrderItem['quantity']);
		$orderItem['value'] = floatval($inOrderItem['total_price']) / $orderItem['quantity'];
		$orderItem['weight'] = $this->getWeight($inOrderItem);

		return $orderItem;
	}

	/**
	 * returns weight
	 *
	 * @param array $inWeight
	 * @return array
	 */
	private function getWeight(array $inWeight): array
	{
		$quantity = intval($inWeight['quantity'] ?? 1);
		$inWeightUnit = $this->orderPayload->getOrderWeight()->getWeightUnit();

		$weight = [];
		$weight['weight'] = floatval($inWeight['weight']) / $quantity;
		$weight['weight_unit'] = $this->getWeightUnit($inWeight['weight_unit'] ?? $inWeightUnit);

		if (false === empty($inWeightUnit) && $weight['weight_unit'] !== $inWeightUnit) {
			$weight['weight'] = (new WeightConverter())->convert($weight['weight'], $inWeightUnit, $weight['weight_unit']);
			$weight['weight_unit'] = $inWeightUnit;
		}

		return $weight;
	}

	/**
	 * returns weight unit
	 *
	 * @param string $inWeightUnit
	 * @return string
	 */
	private function getWeightUnit(string $inWeightUnit): string
	{
		return $this->types->getWeightUnits()->getKey($inWeightUnit);
	}
}
