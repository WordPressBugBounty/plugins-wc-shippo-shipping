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

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\AddressFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\DimensionsFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ItemFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ParcelsFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\WeightFactory;

class PayloadFactory implements PayloadFactoryInterface
{
	/**
	 * @var TypesInterface
	 */
	protected TypesInterface $types;

	/**
	 * @var DictionaryFactory
	 */
	protected DictionaryFactory $dictionaryFactory;

	/**
	 * @var ParcelsFactory
	 */
	protected ParcelsFactory $parcelsFactory;

	/**
	 * @var AddressFactory
	 */
	protected AddressFactory $addressFactory;

	/**
	 * @var ItemFactory
	 */
	protected ItemFactory $itemFactory;

	/**
	 * @var DimensionsFactory
	 */
	protected DimensionsFactory $dimensionsFactory;

	/**
	 * @var WeightFactory
	 */
	protected WeightFactory $weightFactory;

	/**
	 * @var string
	 */
	protected string $hash;

	/**
	 * @var Payload
	 */
	protected Payload $instance;

	/**
	 * constructor
	 *
	 * @param TypesInterface $types
	 * @param DictionaryFactory $dictionaryFactory
	 * @param ParcelsFactory $parcelsFactory
	 * @param AddressFactory $addressFactory
	 * @param ItemFactory $itemFactory
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 */
	public function __construct(
		TypesInterface $types,
		DictionaryFactory $dictionaryFactory,
		ParcelsFactory $parcelsFactory,
		AddressFactory $addressFactory,
		ItemFactory $itemFactory,
		DimensionsFactory $dimensionsFactory,
		WeightFactory $weightFactory
	) {
		$this->types = $types;
		$this->dictionaryFactory = $dictionaryFactory;
		$this->parcelsFactory = $parcelsFactory;
		$this->addressFactory = $addressFactory;
		$this->itemFactory = $itemFactory;
		$this->dimensionsFactory = $dimensionsFactory;
		$this->weightFactory = $weightFactory;

		$this->hash = '';
		$this->instance = new Payload(
			$this->dictionaryFactory->create([]),
			$this->types,
			$this->parcelsFactory,
			$this->addressFactory,
			$this->itemFactory,
			$this->dimensionsFactory,
			$this->weightFactory
		);
	}

	/**
	 * creates Payload
	 *
	 * @param array $data
	 * @return Payload
	 */
	public function create(array $data): Payload
	{
		$dictionary = $this->dictionaryFactory->create($data);
		$hash = $dictionary->getHash();
		if ($this->hash === $hash) {
			return $this->instance;
		}

		$this->hash = $hash;
		$this->instance = new Payload(
			$dictionary,
			$this->types,
			$this->parcelsFactory,
			$this->addressFactory,
			$this->itemFactory,
			$this->dimensionsFactory,
			$this->weightFactory
		);

		return $this->instance;
	}
}
