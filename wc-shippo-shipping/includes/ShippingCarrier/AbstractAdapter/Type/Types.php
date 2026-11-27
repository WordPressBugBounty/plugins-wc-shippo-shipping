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

class Types implements TypesInterface
{
	/**
	 * @var string
	 */
	protected string $textDomain;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $carriers;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $contentTypes;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $currencies;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $services;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $packageTypes;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $orderStatuses;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $statuses;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $stores;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $warehouses;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $completedStatuses;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $dimensionUnits;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $weightUnits;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $labelFormats;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $signatureTypes;

	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $codMethods;

	/**
	 * constructor
	 *
	 * @param string $textDomain
	 */
	public function __construct(string $textDomain)
	{
		$this->textDomain = $textDomain;
		$this->carriers = new Collection([]);
		$this->contentTypes = new Collection([]);
		$this->currencies = new Collection([]);
		$this->packageTypes = new Collection([]);
		$this->services = new Collection([]);
		$this->orderStatuses = new Collection([]);
		$this->statuses = new Collection([]);
		$this->stores = new Collection([]);
		$this->warehouses = new Collection([]);
		$this->completedStatuses = new Collection([]);
		$this->dimensionUnits = new Collection([]);
		$this->weightUnits = new Collection([]);
		$this->labelFormats = new Collection([]);
		$this->signatureTypes = new Collection([]);
		$this->codMethods = new Collection([]);
	}

	/**
	 * returns carriers
	 *
	 * @return CollectionInterface
	 */
	public function getCarriers(): CollectionInterface
	{
		return $this->carriers;
	}

	/**
	 * returns content types
	 *
	 * Enum: MERCHANDISE, DOCUMENTS, GIFT, RETURNED_GOODS, SAMPLE, OTHER
	 *
	 * @return CollectionInterface
	 */
	public function getContentTypes(): CollectionInterface
	{
		return $this->contentTypes;
	}

	/**
	 * returns currencies
	 *
	 * @return CollectionInterface
	 */
	public function getCurrencies(): CollectionInterface
	{
		return $this->currencies;
	}

	/**
	 * returns package types
	 *
	 * @return CollectionInterface
	 */
	public function getPackageTypes(): CollectionInterface
	{
		return $this->packageTypes;
	}

	/**
	 * returns services
	 *
	 * @return CollectionInterface
	 */
	public function getServices(): CollectionInterface
	{
		return $this->services;
	}

	/**
	 * returns order statuses
	 *
	 * @return CollectionInterface
	 */
	public function getOrderStatuses(): CollectionInterface
	{
		return $this->orderStatuses;
	}

	/**
	 * returns statuses
	 *
	 * @return CollectionInterface
	 */
	public function getStatuses(): CollectionInterface
	{
		return $this->statuses;
	}

	/**
	 * returns stores
	 *
	 * @return CollectionInterface
	 */
	public function getStores(): CollectionInterface
	{
		return $this->stores;
	}

	/**
	 * returns warehouses
	 *
	 * @return CollectionInterface
	 */
	public function getWarehouses(): CollectionInterface
	{
		return $this->warehouses;
	}

	/**
	 * returns completed statuses
	 *
	 * @return CollectionInterface
	 */
	public function getCompletedStatuses(): CollectionInterface
	{
		return $this->completedStatuses;
	}

	/**
	 * returns dimension units
	 *
	 * @return CollectionInterface
	 */
	public function getDimensionUnits(): CollectionInterface
	{
		return $this->dimensionUnits;
	}

	/**
	 * returns weight units
	 *
	 * @return CollectionInterface
	 */
	public function getWeightUnits(): CollectionInterface
	{
		return $this->weightUnits;
	}

	/**
	 * returns label formats
	 *
	 * Enum: PNG, PDF, ZPL, EPL2
	 *
	 * @return CollectionInterface
	 */
	public function getLabelFormats(): CollectionInterface
	{
		return $this->labelFormats;
	}

	/**
	 * returns signature types
	 *
	 * Enum: NO_SIGNATURE, STANDARD, ADULT, CERTIFIED, INDIRECT, CARRIER_CONFIRMATION
	 *
	 * @return CollectionInterface
	 */
	public function getSignatureTypes(): CollectionInterface
	{
		return $this->signatureTypes;
	}

	/**
	 * returns COD methods
	 *
	 * Enum: ANY, CASH, CHECK, MONEY_ORDER
	 *
	 * @return CollectionInterface
	 */
	public function getCodMethods(): CollectionInterface
	{
		return $this->codMethods;
	}

	/**
	 * sets carriers
	 *
	 * @param CollectionInterface $carriers
	 * @return void
	 */
	public function setCarriers(CollectionInterface $carriers): void
	{
		$this->carriers = $carriers;
	}

	/**
	 * sets content types
	 *
	 * @param CollectionInterface $contentTypes
	 * @return void
	 */
	public function setContentTypes(CollectionInterface $contentTypes): void
	{
		$this->contentTypes = $contentTypes;
	}

	/**
	 * sets currencies
	 *
	 * @param CollectionInterface $currencies
	 * @return void
	 */
	public function setCurrencies(CollectionInterface $currencies): void
	{
		$this->currencies = $currencies;
	}

	/**
	 * sets package types
	 *
	 * @param CollectionInterface $packageTypes
	 * @return void
	 */
	public function setPackageTypes(CollectionInterface $packageTypes): void
	{
		$this->packageTypes = $packageTypes;
	}

	/**
	 * sets services
	 *
	 * @param CollectionInterface $services
	 * @return void
	 */
	public function setServices(CollectionInterface $services): void
	{
		$this->services = $services;
	}

	/**
	 * sets statuses
	 *
	 * @param CollectionInterface $statuses
	 * @return void
	 */
	public function setStatuses(CollectionInterface $statuses): void
	{
		$this->statuses = $statuses;
	}

	/**
	 * sets stores
	 *
	 * @param CollectionInterface $stores
	 * @return void
	 */
	public function setStores(CollectionInterface $stores): void
	{
		$this->stores = $stores;
	}

	/**
	 * sets warehouses
	 *
	 * @param CollectionInterface $warehouses
	 * @return void
	 */
	public function setWarehouses(CollectionInterface $warehouses): void
	{
		$this->warehouses = $warehouses;
	}

	/**
	 * sets completed statuses
	 *
	 * @param CollectionInterface $completedStatuses
	 * @return void
	 */
	public function setCompletedStatuses(CollectionInterface $completedStatuses): void
	{
		$this->completedStatuses = $completedStatuses;
	}

	/**
	 * sets dimension units
	 *
	 * @param CollectionInterface $dimensionUnits
	 * @return void
	 */
	public function setDimensionUnits(CollectionInterface $dimensionUnits): void
	{
		$this->dimensionUnits = $dimensionUnits;
	}

	/**
	 * sets weight units
	 *
	 * @param CollectionInterface $weightUnits
	 * @return void
	 */
	public function setWeightUnits(CollectionInterface $weightUnits): void
	{
		$this->weightUnits = $weightUnits;
	}

	/**
	 * sets label formats
	 *
	 * @param CollectionInterface $labelFormats
	 * @return void
	 */
	public function setLabelFormats(CollectionInterface $labelFormats): void
	{
		$this->labelFormats = $labelFormats;
	}

	/**
	 * sets signature types
	 *
	 * @param CollectionInterface $signatureTypes
	 * @return void
	 */
	public function setSignatureTypes(CollectionInterface $signatureTypes): void
	{
		$this->signatureTypes = $signatureTypes;
	}

	/**
	 * sets COD methods
	 *
	 * @param CollectionInterface $codMethods
	 * @return void
	 */
	public function setCodMethods(CollectionInterface $codMethods): void
	{
		$this->codMethods = $codMethods;
	}
}
