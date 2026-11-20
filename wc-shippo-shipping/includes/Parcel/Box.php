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

namespace OneTeamSoftware\Parcel;

class Box
{
	/**
	 * @var string
	 */
	protected $boxName;

	/**
	 * @var string
	 */
	protected $type;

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
	protected $thickness;

	/**
	 * @var float
	 */
	protected $maxweight;

	/**
	 * @var int
	 */
	protected $maxItems;

	/**
	 * @var float
	 */
	protected $maxvolume;

	/**
	 * constructor
	 *
	 * @param array $box
	 */
	public function __construct(array $box)
	{
		$this->boxName = empty($box['boxName']) ? 'Box' : $box['boxName'];
		$this->type = empty($box['type']) ? 'parcel' : $box['type'];
		$this->length = round(floatval($box['length'] ?? 0), 2);
		$this->width = round(floatval($box['width'] ?? 0), 2);
		$this->height = round(floatval($box['height'] ?? 0), 2);
		$this->weight = round(floatval($box['weight'] ?? 0), 2);
		$this->thickness = round(floatval($box['thickness'] ?? 0), 2);
		$this->maxweight = round(floatval($box['maxweight'] ?? 0), 2);
		$this->maxItems = intval($box['maxItems'] ?? 0);
		$this->maxvolume = round($this->calcMaxVolume(), 2);
	}

	/**
	 * returns box name
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return $this->boxName;
	}

	/**
	 * returns box type
	 *
	 * @return string
	 */
	public function getType(): string
	{
		return $this->type;
	}

	/**
	 * returns box length
	 *
	 * @return float
	 */
	public function getLength(): float
	{
		return $this->length;
	}

	/**
	 * returns box width
	 *
	 * @return float
	 */
	public function getWidth(): float
	{
		return $this->width;
	}

	/**
	 * returns box height
	 *
	 * @return float
	 */
	public function getHeight(): float
	{
		return $this->height;
	}

	/**
	 * returns box weight
	 *
	 * @return float
	 */
	public function getWeight(): float
	{
		return $this->weight;
	}

	/**
	 * returns box wall thickness
	 *
	 * @return float
	 */
	public function getThickness(): float
	{
		return $this->thickness;
	}

	/**
	 * returns max weight that box can carry
	 *
	 * @return float
	 */
	public function getMaxWeight(): float
	{
		return $this->maxweight;
	}

	/**
	 * returns max items that box can fit
	 *
	 * @return integer
	 */
	public function getMaxItems(): int
	{
		return $this->maxItems;
	}

	/**
	 * returns max volume that box can fit
	 *
	 * @return float
	 */
	public function getMaxVolume(): float
	{
		return $this->maxvolume;
	}

	/**
	 * converts box to array
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		return [
			'boxName' => $this->boxName,
			'type' => $this->type,
			'length' => $this->length,
			'width' => $this->width,
			'height' => $this->height,
			'weight' => $this->weight,
			'thickness' => $this->thickness,
			'maxweight' => $this->maxweight,
			'maxItems' => $this->maxItems,
			'maxvolume' => $this->maxvolume,
		];
	}

	/**
	 * calculates and returns max volume
	 *
	 * @return float
	 */
	protected function calcMaxVolume(): float
	{
		$width = $this->width;
		$height = $this->height;
		$length = $this->length;

		$thickness = $this->thickness;
		$thickness *= 2;

		if ($thickness < $width) {
			$width -= $thickness;
		}
		if ($thickness < $height) {
			$height -= $thickness;
		}
		if ($thickness < $length) {
			$length -= $thickness;
		}

		return $width * $height * $length;
	}
}
