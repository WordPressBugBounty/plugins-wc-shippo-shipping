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

namespace OneTeamSoftware\WC\Parcel;

use DmitryRechkin\NumberParser\NumberParser;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Parcel\BulkPacker;
use OneTeamSoftware\Parcel\Filter\AddToPropertyValues;
use OneTeamSoftware\Parcel\Filter\CombineParcels;
use OneTeamSoftware\Parcel\Filter\DefaultPropertyValues;
use OneTeamSoftware\Parcel\Filter\FixItemsWeight;
use OneTeamSoftware\Parcel\Filter\MinPropertyValues;
use OneTeamSoftware\Parcel\Filter\MultiplyPropertyValuesBy;
use OneTeamSoftware\Parcel\Filter\ParcelFilters;
use OneTeamSoftware\Parcel\Filter\ParcelsFilters;
use OneTeamSoftware\Parcel\Filter\UseCubeDimensions;
use OneTeamSoftware\Parcel\PackerInterface as SingleParcelPackerInterface;

/**
 * Free framework parcel packer. Reproduces today's free packing (one item per
 * parcel, plus the same php-parcel filter chain) by reusing the Rule-free
 * php-parcel classes (SingleItemPacker, Fitter, BulkPacker, Filter/*) verbatim.
 *
 * Unlike \OneTeamSoftware\WC\Parcel\Packer, this class has no dependency on the
 * Rule-coupled php-wc-parcel/php-wc-rule packages: it omits the box-matching
 * (RulesConfigurator/Taxonomy/boxRules->match()) that is inert for free anyway,
 * since free never configures boxes.
 */
class SimpleParcelPacker implements PackerInterface
{
	protected BulkPacker $packer;

	protected LoggerInterface $logger;

	protected PackageContentsToItems $packageContentsToItems;

	protected ParcelFilters $parcelFilters;

	protected ParcelsFilters $parcelsFilters;

	protected bool $combineBoxes;

	protected float $defaultLength;

	protected float $defaultWidth;

	protected float $defaultHeight;

	protected float $defaultWeight;

	protected float $minWeight;

	protected float $weightAdjustmentPercent;

	protected float $weightAdjustment;

	protected bool $useCubeDimensions;

	protected NumberParser $numberParser;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param SingleParcelPackerInterface $packer
	 */
	public function __construct(
		LoggerInterface $logger,
		SingleParcelPackerInterface $packer
	) {
		$this->logger = $logger;
		$this->packer = new BulkPacker($this->logger, $packer);

		$this->combineBoxes = false;
		$this->defaultLength = 0;
		$this->defaultWidth = 0;
		$this->defaultHeight = 0;
		$this->defaultWeight = 0;
		$this->minWeight = 0;
		$this->weightAdjustmentPercent = 0;
		$this->weightAdjustment = 0;
		$this->useCubeDimensions = false;
		$this->numberParser = new NumberParser();

		$this->packageContentsToItems = new PackageContentsToItems($this->logger, new ProductToItem());
		$this->initFilters();
	}

	/**
	 * set settings
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		foreach ($settings as $key => $val) {
			if (is_string($key) && property_exists($this, $key)) {
				if ($val === 'yes') {
					$this->$key = true;
				} elseif ($val === 'no') {
					$this->$key = false;
				} elseif (is_bool($this->$key)) {
					$this->$key = filter_var($val, FILTER_VALIDATE_BOOLEAN);
				} elseif (is_numeric($this->$key)) {
					$this->$key = $this->numberParser->parseFloat($val);
				} else {
					$this->$key = $val;
				}
			}
		}

		$this->loadFilters();
	}

	/**
	 * pack parcel
	 *
	 * @param array $packageContents
	 * @return array
	 */
	public function pack(array $packageContents): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'pack');

		$parcels = $this->packer->pack($this->packageContentsToItems->getItems($packageContents));

		return $this->parcelsFilters->filter($parcels);
	}

	/**
	 * initialized filters
	 *
	 * @return void
	 */
	private function initFilters(): void
	{
		$this->parcelFilters = new ParcelFilters($this->logger);
		$this->parcelsFilters = new ParcelsFilters($this->logger);
	}

	/**
	 * loads filters
	 *
	 * @return void
	 */
	private function loadFilters(): void
	{
		$this->initFilters();

		$this->addCombineParcelsFilter();
		$this->addMultiplyPropertyValuesByFilter();
		$this->addAddToPropertyValuesFilter();
		$this->addDefaultPropertyValuesFilter();
		$this->addUseCubeDimensionsFilter();
		$this->addFixItemsWeightFilter();
		$this->addParcelFiltersToParcelsFilters();
	}

	/**
	 * adds combine parcels filter
	 *
	 * @return void
	 */
	private function addCombineParcelsFilter(): void
	{
		if ($this->combineBoxes) {
			$this->parcelsFilters->addFilter(new CombineParcels($this->logger));
		}
	}

	/**
	 * adds multiply property values by filter
	 *
	 * @return void
	 */
	private function addMultiplyPropertyValuesByFilter(): void
	{
		if ($this->weightAdjustmentPercent > 0) {
			$this->parcelFilters->addFilter(new MultiplyPropertyValuesBy($this->logger, ['weight' => $this->weightAdjustmentPercent]));
		}
	}

	/**
	 * adds add to property values filter
	 *
	 * @return void
	 */
	private function addAddToPropertyValuesFilter(): void
	{
		if ($this->weightAdjustment > 0) {
			$this->parcelFilters->addFilter(new AddToPropertyValues($this->logger, ['weight' => $this->weightAdjustment]));
		}
	}

	/**
	 * adds default and min property values filters
	 *
	 * @return void
	 */
	private function addDefaultPropertyValuesFilter(): void
	{
		$defaultPropertyValues = [];
		if ($this->defaultLength > 0) {
			$defaultPropertyValues['length'] = $this->defaultLength;
		}
		if ($this->defaultWidth > 0) {
			$defaultPropertyValues['width'] = $this->defaultWidth;
		}
		if ($this->defaultHeight > 0) {
			$defaultPropertyValues['height'] = $this->defaultHeight;
		}
		if ($this->defaultWeight > 0) {
			$defaultPropertyValues['weight'] = $this->defaultWeight;
		}

		if (!empty($defaultPropertyValues)) {
			$this->parcelFilters->addFilter(new DefaultPropertyValues($this->logger, $defaultPropertyValues));
		}

		// Handle minimum weight separately using MinPropertyValues
		if ($this->minWeight > 0) {
			$this->parcelFilters->addFilter(new MinPropertyValues($this->logger, ['weight' => $this->minWeight]));
		}
	}

	/**
	 * adds cube dimensions filter
	 *
	 * @return void
	 */
	private function addUseCubeDimensionsFilter(): void
	{
		if ($this->useCubeDimensions) {
			$this->parcelFilters->addFilter(new UseCubeDimensions($this->logger));
		}
	}

	/**
	 * adds fix items weight filter
	 *
	 * @return void
	 */
	private function addFixItemsWeightFilter(): void
	{
		$this->parcelFilters->addFilter(new FixItemsWeight($this->logger));
	}

	/**
	 * adds parcel filters to parcels filters
	 *
	 * @return void
	 */
	private function addParcelFiltersToParcelsFilters(): void
	{
		$this->parcelsFilters->addFilter($this->parcelFilters);
	}
}
