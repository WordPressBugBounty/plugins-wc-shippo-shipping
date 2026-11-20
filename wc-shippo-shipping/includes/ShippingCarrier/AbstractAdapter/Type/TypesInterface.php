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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type;

interface TypesInterface
{
	/**
	 * returns carriers
	 *
	 * @return CollectionInterface
	 */
	public function getCarriers(): CollectionInterface;

	/**
	 * returns content types
	 *
	 * Enum: MERCHANDISE, DOCUMENTS, GIFT, RETURNED_GOODS, SAMPLE, OTHER
	 *
	 * @return CollectionInterface
	 */
	public function getContentTypes(): CollectionInterface;

	/**
	 * returns currencies
	 *
	 * @return CollectionInterface
	 */
	public function getCurrencies(): CollectionInterface;

	/**
	 * returns package types
	 *
	 * @return CollectionInterface
	 */
	public function getPackageTypes(): CollectionInterface;

	/**
	 * returns services
	 *
	 * @return CollectionInterface
	 */
	public function getServices(): CollectionInterface;

	/**
	 * returns statuses
	 *
	 * @return CollectionInterface
	 */
	public function getStatuses(): CollectionInterface;

	/**
	 * returns order statuses
	 *
	 * @return CollectionInterface
	 */
	public function getOrderStatuses(): CollectionInterface;

	/**
	 * returns stores
	 *
	 * @return CollectionInterface
	 */
	public function getStores(): CollectionInterface;

	/**
	 * returns warehouses
	 *
	 * @return CollectionInterface
	 */
	public function getWarehouses(): CollectionInterface;

	/**
	 * returns completed statuses
	 *
	 * @return CollectionInterface
	 */
	public function getCompletedStatuses(): CollectionInterface;

	/**
	 * returns dimension units
	 *
	 * @return CollectionInterface
	 */
	public function getDimensionUnits(): CollectionInterface;

	/**
	 * returns weight units
	 *
	 * @return CollectionInterface
	 */
	public function getWeightUnits(): CollectionInterface;

	/**
	 * returns label formats
	 *
	 * Enum: PNG, PDF, ZPL, EPL2
	 *
	 * @return CollectionInterface
	 */
	public function getLabelFormats(): CollectionInterface;

	/**
	 * returns signature types
	 *
	 * Enum: NO_SIGNATURE, STANDARD, ADULT, CERTIFIED, DIRECT, INDIRECT, CARRIER_CONFIRMATION
	 *
	 * @return CollectionInterface
	 */
	public function getSignatureTypes(): CollectionInterface;

	/**
	 * returns COD methods
	 *
	 * Enum: ANY, CASH, CHECK, MONEY_ORDER
	 *
	 * @return CollectionInterface
	 */
	public function getCodMethods(): CollectionInterface;

	/**
	 * sets carriers
	 *
	 * @param CollectionInterface $carriers
	 * @return void
	 */
	public function setCarriers(CollectionInterface $carriers): void;

	/**
	 * sets content types
	 *
	 * Enum: MERCHANDISE, DOCUMENTS, GIFT, RETURNED_GOODS, SAMPLE, OTHER
	 *
	 * @param CollectionInterface $contentTypes
	 * @return void
	 */
	public function setContentTypes(CollectionInterface $contentTypes): void;

	/**
	 * sets currencies
	 *
	 * @param CollectionInterface $currencies
	 * @return void
	 */
	public function setCurrencies(CollectionInterface $currencies): void;

	/**
	 * sets package types
	 *
	 * @param CollectionInterface $packageTypes
	 * @return void
	 */
	public function setPackageTypes(CollectionInterface $packageTypes): void;

	/**
	 * sets services
	 *
	 * @param CollectionInterface $services
	 * @return void
	 */
	public function setServices(CollectionInterface $services): void;

	/**
	 * sets statuses
	 *
	 * @param CollectionInterface $statuses
	 * @return void
	 */
	public function setStatuses(CollectionInterface $statuses): void;

	/**
	 * sets stores
	 *
	 * @param CollectionInterface $stores
	 * @return void
	 */
	public function setStores(CollectionInterface $stores): void;

	/**
	 * sets warehouses
	 *
	 * @param CollectionInterface $warehouses
	 * @return void
	 */
	public function setWarehouses(CollectionInterface $warehouses): void;

	/**
	 * sets completed statuses
	 *
	 * @param CollectionInterface $completedStatuses
	 * @return void
	 */
	public function setCompletedStatuses(CollectionInterface $completedStatuses): void;

	/**
	 * sets dimension units
	 *
	 * @param CollectionInterface $dimensionUnits
	 * @return void
	 */
	public function setDimensionUnits(CollectionInterface $dimensionUnits): void;

	/**
	 * sets weight units
	 *
	 * @param CollectionInterface $weightUnits
	 * @return void
	 */
	public function setWeightUnits(CollectionInterface $weightUnits): void;

	/**
	 * sets label formats
	 *
	 * @param CollectionInterface $labelFormats
	 * @return void
	 */
	public function setLabelFormats(CollectionInterface $labelFormats): void;

	/**
	 * sets signature types
	 *
	 * @param CollectionInterface $signatureTypes
	 * @return void
	 */
	public function setSignatureTypes(CollectionInterface $signatureTypes): void;

	/**
	 * sets COD methods
	 *
	 * @param CollectionInterface $codMethods
	 * @return void
	 */
	public function setCodMethods(CollectionInterface $codMethods): void;
}
