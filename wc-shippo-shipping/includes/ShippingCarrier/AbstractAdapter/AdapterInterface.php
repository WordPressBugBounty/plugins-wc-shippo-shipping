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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter;

use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Form\FormInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

interface AdapterInterface
{
	/**
	 * returns adapter name
	 *
	 * @return string
	 */
	public function getName(): string;

	/**
	 * returns types
	 *
	 * @return TypesInterface
	 */
	public function getTypes(): TypesInterface;

	/**
	 * returns features
	 *
	 * @return FeaturesInterface
	 */
	public function getFeatures(): FeaturesInterface;

	/**
	 * returns form
	 *
	 * @return FormInterface
	 */
	public function getForm(): FormInterface;

	/**
	 * initializes adapter with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function init(array $params): PromiseInterface;

	/**
	 * returns true when shipment is domestic
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function isDomesticShipment(array $params): bool;

	/**
	 * validates given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function validate(array $params): PromiseInterface;

	/**
	 * returns true when get shipments end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetShipments(array $params): bool;

	/**
	 * calls get shipments end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getShipments(array $params): PromiseInterface;

	/**
	 * returns true when get shipment end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetShipment(array $params): bool;

	/**
	 * calls get shipment end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getShipment(array $params): PromiseInterface;

	/**
	 * returns true when get rates end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetRates(array $params): bool;

	/**
	 * calls get rates end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getRates(array $params): PromiseInterface;

	/**
	 * returns true when create batch end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canCreateBatch(array $params): bool;

	/**
	 * calls create batch end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function createBatch(array $params): PromiseInterface;

	/**
	 * returns true when get batch end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetBatch(array $params): bool;

	/**
	 * calls get batch end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getBatch(array $params): PromiseInterface;

	/**
	 * returns true when create manifest end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canCreateManifest(array $params): bool;

	/**
	 * calls create manifest end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function createManifest(array $params): PromiseInterface;

	/**
	 * returns true when get manifest end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetManifest(array $params): bool;

	/**
	 * calls get manifest end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getManifest(array $params): PromiseInterface;

	/**
	 * returns true when create shipment end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canCreateShipment(array $params): bool;

	/**
	 * calls create shipment end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function createShipment(array $params): PromiseInterface;

	/**
	 * returns true when buy shipment end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canBuyShipment(array $params): bool;

	/**
	 * calls buy shipment end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function buyShipment(array $params): PromiseInterface;

	/**
	 * returns true when cancel shipment end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canCancelShipment(array $params): bool;

	/**
	 * calls cancel shipment end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function cancelShipment(array $params): PromiseInterface;

	/**
	 * returns true when refund shipment end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canRefundShipment(array $params): bool;

	/**
	 * calls refund shipment end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function refundShipment(array $params): PromiseInterface;

	/**
	 * returns true when create order end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canCreateOrder(array $params): bool;

	/**
	 * calls create order end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function createOrder(array $params): PromiseInterface;

	/**
	 * returns true when get order end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetOrder(array $params): bool;

	/**
	 * calls get order end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getOrder(array $params): PromiseInterface;

	/**
	 * returns true when create pickup end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canCreatePickup(array $params): bool;

	/**
	 * calls create pickup end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function createPickup(array $params): PromiseInterface;

	/**
	 * returns true when get locations end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canGetLocations(array $params): bool;

	/**
	 * calls get locations end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function getLocations(array $params): PromiseInterface;

	/**
	 * returns true when address address end point can be called
	 *
	 * @param array $params
	 * @return boolean
	 */
	public function canValidateAddress(array $params): bool;

	/**
	 * calls validate address end point with given parameters
	 *
	 * @param array $params
	 * @return PromiseInterface
	 */
	public function validateAddress(array $params): PromiseInterface;
}
