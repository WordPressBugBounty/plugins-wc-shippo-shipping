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

// phpcs:disable SlevomatCodingStandard.TypeHints.PropertyTypeHint -- typed properties need PHP 7.4; plugins using php-parcel still support 7.3 (PHP-371)

namespace OneTeamSoftware\Parcel;

class Item
{
	/**
	 * @var string
	 */
	protected $id;

	/**
	 * @var string
	 */
	protected $name;

	/**
	 * @var string
	 */
	protected $sku;

	/**
	 * @var float
	 */
	protected $value;

	/**
	 * @var float
	 */
	protected $length;

	/**
	 * @var float
	 */
	protected $width;

	/**
	 * @var float
	 */
	protected $height;

	/**
	 * @var float
	 */
	protected $weight;

	/**
	 * @var float
	 */
	protected $volume;

	/**
	 * @var array
	 */
	protected $allowedBoxNames;

	/**
	 * constructor
	 *
	 * @param array $item
	 */
	public function __construct(array $item)
	{
		$this->id = (string)($item['id'] ?? '');
		$this->name = (string)($item['name'] ?? '');
		$this->sku = (string)($item['sku'] ?? '');
		$this->value = round(floatval($item['value'] ?? 0), 2);
		$this->length = round(floatval($item['length'] ?? 0), 2);
		$this->width = round(floatval($item['width'] ?? 0), 2);
		$this->height = round(floatval($item['height'] ?? 0), 2);
		$this->weight = round(floatval($item['weight'] ?? 0), 2);
		$this->volume = round($this->length * $this->width * $this->height, 2);
		// box names are strings; array_keys() turns numeric names like '4' into int 4
		$this->allowedBoxNames = array_map('strval', $item['allowedBoxNames'] ?? []);
	}

	/**
	 * returns item id
	 *
	 * @return string
	 */
	public function getId(): string
	{
		return $this->id;
	}

	/**
	 * returns item name
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return $this->name;
	}

	/**
	 * returns item sku
	 *
	 * @return string
	 */
	public function getSku(): string
	{
		return $this->sku;
	}

	/**
	 * returns item value
	 *
	 * @return float
	 */
	public function getValue(): float
	{
		return $this->value;
	}

	/**
	 * returns item length
	 *
	 * @return float
	 */
	public function getLength(): float
	{
		return $this->length;
	}

	/**
	 * returns item width
	 *
	 * @return float
	 */
	public function getWidth(): float
	{
		return $this->width;
	}

	/**
	 * returns item height
	 *
	 * @return float
	 */
	public function getHeight(): float
	{
		return $this->height;
	}

	/**
	 * returns item weight
	 *
	 * @return float
	 */
	public function getWeight(): float
	{
		return $this->weight;
	}

	/**
	 * returns item volume
	 *
	 * @return float
	 */
	public function getVolume(): float
	{
		return $this->volume;
	}

	/**
	 * returns allowed box names
	 *
	 * @return array
	 */
	public function getAllowedBoxNames(): array
	{
		return $this->allowedBoxNames;
	}

	/**
	 * converts item to array
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		return [
			'id' => $this->id,
			'name' => $this->name,
			'sku' => $this->sku,
			'value' => $this->value,
			'length' => $this->length,
			'width' => $this->width,
			'height' => $this->height,
			'weight' => $this->weight,
			'volume' => $this->volume,
			'allowedBoxNames' => $this->allowedBoxNames,
		];
	}
}
