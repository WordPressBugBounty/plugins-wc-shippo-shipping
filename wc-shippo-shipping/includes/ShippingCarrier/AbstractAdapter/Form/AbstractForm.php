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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Form;

abstract class AbstractForm implements FormInterface
{
	/**
	 * @var string
	 */
	protected string $textDomain;

	/**
	 * constructor
	 *
	 * @param string $textDomain
	 */
	public function __construct(string $textDomain)
	{
		$this->textDomain = $textDomain;
	}

	/**
	 * returns field values
	 *
	 * @param array $params
	 * @return array
	 */
	public function getFieldValues(array $params): array
	{
		$values = [];

		$fields = $this->getFields();
		$keys = array_keys($fields);

		foreach ($keys as $key) {
			if (isset($params[$key])) {
				$values[$key] = $params[$key];
			}
		}

		return $values;
	}
}
