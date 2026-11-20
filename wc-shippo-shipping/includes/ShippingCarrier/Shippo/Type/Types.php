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

namespace OneTeamSoftware\ShippingCarrier\Shippo\Type;

class Types extends \OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Types
{
	/**
	 * constructor
	 *
	 * @param string $textDomain
	 */
	public function __construct(string $textDomain)
	{
		parent::__construct($textDomain);

		$this->carriers = new Carriers($this->textDomain);
		$this->contentTypes = new ContentTypes();
		$this->currencies = new Currencies();
		$this->packageTypes = new PackageTypes($this->textDomain);
		$this->services = new Services($this->textDomain);
		$this->statuses = new Statuses($this->textDomain);
		$this->completedStatuses = new CompletedStatuses($this->textDomain);
		$this->signatureTypes = new SignatureTypes($this->textDomain);
		$this->codMethods = new CodMethods();
		$this->labelFormats = new LabelFormats($textDomain);
		$this->dimensionUnits = new DimensionUnits();
		$this->weightUnits = new WeightUnits();
		$this->orderStatuses = new OrderStatuses();
	}
}
