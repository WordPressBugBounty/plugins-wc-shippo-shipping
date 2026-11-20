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

namespace OneTeamSoftware\UnitConverter;

class UnitConverter implements UnitConverterInterface
{
	/**
	 * @var string
	 */
	protected string $defaultFromUnit;

	/**
	 * @var array<mixed>
	 */
	protected array $fromMultipliers;

	/**
	 * @var array<mixed>
	 */
	protected array $toMultipliers;

	/**
	 * constructor
	 *
	 * @param array $fromMultipliers
	 * @param array $toMultipliers
	 * @param string|null $defaultFromUnit
	 */
	public function __construct(array $fromMultipliers, array $toMultipliers, ?string $defaultFromUnit = null)
	{
		$this->fromMultipliers = $fromMultipliers;
		$this->toMultipliers = $toMultipliers;
		$this->defaultFromUnit = $defaultFromUnit ?? current(array_keys($this->fromMultipliers));
	}

	/**
	 * converts a given value to a requested unit from a given unit
	 *
	 * The converted value is truncated (never rounded up) to two decimal places,
	 * see self::truncate() for the details.
	 *
	 * @param float $value
	 * @param string $toUnit
	 * @param string|null $fromUnit
	 * @return float
	 */
	public function convert(float $value, string $toUnit, ?string $fromUnit = null): float
	{
		$toUnit = strtolower($toUnit);
		$fromUnit = strtolower($fromUnit ?? $this->defaultFromUnit);

		if (empty($fromUnit) || $toUnit === $fromUnit) {
			return $value;
		}

		if (isset($this->fromMultipliers[$fromUnit])) {
			$value *= $this->fromMultipliers[$fromUnit];
		}

		if (isset($this->toMultipliers[$toUnit])) {
			$value *= $this->toMultipliers[$toUnit];
		}

		return $this->truncate($value);
	}

	/**
	 * truncates the given value to two decimal places without ever rounding it up
	 *
	 * Carriers enforce weight and dimension ceilings in the converted unit. A value
	 * that is rounded up can end up above the true value and the carrier then refuses
	 * to sell the service. For example 2 kg is 70.548 oz, which rounds to 70.55 oz and
	 * converts back to 2.000057 kg - over a 2 kg ceiling - and the carrier responds
	 * with HTTP 422 SHIPMENT.POSTAGE.FAILURE.
	 *
	 * A converted value is therefore never allowed to exceed the true value: it is
	 * truncated towards zero instead, which keeps it at or below the true value.
	 *
	 * Negative values are truncated towards zero as well, so that the magnitude of the
	 * result never exceeds the magnitude of the true value either. The sign is always
	 * preserved and a negative value is never silently turned into zero.
	 *
	 * @param float $value
	 * @return float
	 */
	protected function truncate(float $value): float
	{
		$truncated = floor(abs($value) * 100) / 100;

		return $value < 0 ? -$truncated : $truncated;
	}
}
