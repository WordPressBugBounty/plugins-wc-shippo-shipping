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

namespace OneTeamSoftware\ShippingCarrier\Shippo\Form;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Form\AbstractForm;

class Form extends AbstractForm
{
	/**
	 * returns array of field definitions
	 *
	 * @return array
	 */
	public function getFields(): array
	{
		$formFields = [
			'shippo_terms' => [
				'type' => 'title',
				'description' => sprintf(
					'<div class="notice notice-info inline"><p>%s<br/>%s</p></div>',
					__('Please note that new Shippo accounts require manual verification.', $this->textDomain),
					// @codingStandardsIgnoreLine
					__('If plugin has suddently stopped returning shipping rates then you will have to email to support@goshippo.com to re-activate your account.', $this->textDomain)
				),
			],
			'liveApiToken' => [
				'title' => __('Live API Token', $this->textDomain),
				'type' => 'password',
				'description' => sprintf(
					__('You can find it in your Shippo account on %sSettings -> Integrations -> API%s page.', $this->textDomain),
					'<a href="https://app.goshippo.com/settings/api/" target="_blank">',
					'</a>'
				),
			],
			'testApiToken' => [
				'title' => __('Sandbox / Test API Token', $this->textDomain),
				'type' => 'password',
				'description' => sprintf(
					__('You can find it in your Shippo account on %sSettings -> Integrations -> API%s page.', $this->textDomain),
					'<a href="https://app.goshippo.com/settings/api/" target="_blank">',
					'</a>'
				),
			],
			'aesItn' => [
				'title' => __('AES / ITN Reference', $this->textDomain),
				'type' => 'text',
				'description' => __('AES / ITN reference number for international shipments over $2,500 originating '
					. 'from the United States. Leave empty for shipments under $2,500 (NOEEI 30.37(a) exemption '
					. 'will be used automatically).', $this->textDomain),
				'default' => '',
			],
		];

		return $formFields;
	}
}
