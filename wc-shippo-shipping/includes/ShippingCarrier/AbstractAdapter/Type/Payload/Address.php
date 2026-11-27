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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;

use DmitryRechkin\Collections\Dictionary\DictionaryInterface;

class Address
{
	/**
	 * @var DictionaryInterface
	 */
	private DictionaryInterface $dictionary;

	/**
	 * constructor
	 *
	 * @param DictionaryInterface $dictionary
	 */
	public function __construct(DictionaryInterface $dictionary)
	{
		$this->dictionary = $dictionary;
	}

	/**
	 * returns name
	 *
	 * @return string
	 */
	public function getName(): string
	{
		$name = $this->dictionary->getString('name');

		return empty($name) ? $this->getCompany() : $name;
	}

	/**
	 * returns company
	 *
	 * @return string
	 */
	public function getCompany(): string
	{
		return $this->dictionary->getString('company');
	}

	/**
	 * returns true when company is set
	 *
	 * @return boolean
	 */
	public function isResidential(): bool
	{
		return empty($this->getCompany());
	}

	/**
	 * returns true when address validation has been requested
	 *
	 * @return boolean
	 */
	public function isValidateAddress(): bool
	{
		return $this->dictionary->getBool('validate_address');
	}

	/**
	 * returns phone
	 *
	 * @return string
	 */
	public function getPhone(): string
	{
		return $this->dictionary->getString('phone');
	}

	/**
	 * returns email
	 *
	 * @return string
	 */
	public function getEmail(): string
	{
		return $this->dictionary->getString('email');
	}

	/**
	 * returns country
	 *
	 * @return string
	 */
	public function getCountry(): string
	{
		return strtoupper($this->dictionary->getString('country'));
	}

	/**
	 * returns state
	 *
	 * @return string
	 */
	public function getState(): string
	{
		return $this->dictionary->getString('state');
	}

	/**
	 * returns postal code
	 *
	 * @return string
	 */
	public function getPostalCode(): string
	{
		return $this->dictionary->getString('postal_code');
	}

	/**
	 * returns city
	 *
	 * @return string
	 */
	public function getCity(): string
	{
		return $this->dictionary->getString('city');
	}

	/**
	 * returns address line #1
	 *
	 * @return string
	 */
	public function getAddressLine1(): string
	{
		return $this->dictionary->getString('address_line_1');
	}

	/**
	 * returns address line #2
	 *
	 * @return string
	 */
	public function getAddressLine2(): string
	{
		return $this->dictionary->getString('address_line_2');
	}

	/**
	 * returns address line #3
	 *
	 * @return string
	 */
	public function getAddressLine3(): string
	{
		return $this->dictionary->getString('address_line_3');
	}
}
