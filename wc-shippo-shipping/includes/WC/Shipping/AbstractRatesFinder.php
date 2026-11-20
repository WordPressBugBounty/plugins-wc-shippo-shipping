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

namespace OneTeamSoftware\WC\Shipping;

use OneTeamSoftware\Logger\LoggerInterface;

abstract class AbstractRatesFinder
{
	protected string $id;

	protected ?string $error;

	/**
	 * @var string[]
	 */
	protected array $validationErrors;

	/**
	 * @var mixed[]
	 */
	protected array $settings;

	protected LoggerInterface $logger;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param LoggerInterface $logger
	 * @param array $settings
	 */
	public function __construct(string $id, LoggerInterface $logger, array $settings = [])
	{
		$this->id = $id;
		$this->error = null;
		$this->validationErrors = [];
		$this->settings = [];

		$this->logger = $logger;

		$this->setSettings($settings);
	}

	/**
	 * sets settings
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		foreach ($settings as $key => $val) {
			if (is_string($key) && property_exists($this, $key)) {
				// Coerce to match the property's current type
				if (is_bool($this->$key)) {
					$this->$key = filter_var($val, FILTER_VALIDATE_BOOLEAN);
				} elseif (is_int($this->$key)) {
					$this->$key = intval($val);
				} elseif (is_float($this->$key)) {
					$this->$key = floatval($val);
				} else {
					$this->$key = $val;
				}
			}
		}

		$this->settings = array_merge($this->settings, $settings);
	}

	/**
	 * returns validation errors
	 *
	 * @return array
	 */
	public function getValidationErrors(): array
	{
		return $this->validationErrors;
	}

	/**
	 * returns error message
	 *
	 * @return string
	 */
	public function getError(): ?string
	{
		return $this->error;
	}

	/**
	 * finds shipping rates for a given package
	 *
	 * @param array $package
	 * @return array
	 */
	abstract public function findShippingRates(array $package): array;
}
