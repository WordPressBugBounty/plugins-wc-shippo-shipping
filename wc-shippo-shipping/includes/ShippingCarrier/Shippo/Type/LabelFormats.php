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

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Collection;

class LabelFormats extends Collection
{
	/**
	 * constructor
	 *
	 * @param string $textDomain
	 */
	public function __construct(string $textDomain)
	{
		parent::__construct(
			[
				'PDF' => __('PDF Letter', $textDomain),
				'PDF_2.3x7.5' => __('PDF 2.3x7.5', $textDomain),
				'PDF_4x6' => __('PDF 4x6', $textDomain),
				'PDF_4x8' => __('PDF 4x8', $textDomain),
				'PDF_A4' => __('PDF A4', $textDomain),
				'PDF_A6' => __('PDF A6', $textDomain),
				'PNG' => __('PNG', $textDomain),
				'PNG_2.3x7.5' => __('PNG 2.3x7.5', $textDomain),
				'ZPLII' => __('ZPLII', $textDomain),
			]
		);
	}
}
