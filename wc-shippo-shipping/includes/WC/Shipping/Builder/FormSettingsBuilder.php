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

namespace OneTeamSoftware\WC\Shipping\Builder;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Form\FormInterface;

class FormSettingsBuilder implements BuilderInterface
{
	private FormInterface $form;

	/**
	 * constructor
	 *
	 * @param FormInterface $form
	 */
	public function __construct(FormInterface $form)
	{
		$this->form = $form;
	}

	/**
	 * returns form settings array
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		$keys = array_keys($this->form->getFields());
		$settings = [];

		foreach ($keys as $key) {
			if (isset($data[$key])) {
				$settings[$key] = $data[$key];
			}
		}

		return $settings;
	}
}
