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

class Carriers extends Collection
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
				'apc_postal' => __('APC Postal', $textDomain),
				'australia_post' => __('Australia Post (also used for Startrack)', $textDomain),
				'aramex' => __('Aramex', $textDomain),
				'asendia_us' => __('Asendia', $textDomain),
				'axlehire' => __('AxleHire', $textDomain),
				'borderguru' => __('BorderGuru', $textDomain),
				'boxberry' => __('Boxberry', $textDomain),
				'bring' => __('Bring (also used for Posten Norge)', $textDomain),
				'canada_post' => __('Canada Post', $textDomain),
				'cdl' => __('CDL', $textDomain),
				'correios_br' => __('Correios Brazil', $textDomain),
				'correos_espana' => __('Correos Espana', $textDomain),
				'collect_plus' => __('CollectPlus', $textDomain),
				'couriersplease' => __('CouriersPlease', $textDomain),
				'deutsche_post' => __('Deutsche Post', $textDomain),
				'dhl_benelux' => __('DHL Benelux', $textDomain),
				'dhl_germany' => __('DHL Germany', $textDomain),
				'dhl_ecommerce' => __('DHL eCommerce', $textDomain),
				'dhl_express' => __('DHL Express', $textDomain),
				'dpd_germany' => __('DPD Germany', $textDomain),
				'dpd_uk' => __('DPD UK', $textDomain),
				'estafeta' => __('Estafeta', $textDomain),
				'fastway_australia' => __('Fastway Australia', $textDomain),
				'fedex' => __('FedEx', $textDomain),
				'gls_de' => __('GLS Germany', $textDomain),
				'gls_fr' => __('GLS France', $textDomain),
				'globegistics' => __('Globegistics', $textDomain),
				'gophr' => __('Gophr', $textDomain),
				'gso' => __('GSO', $textDomain),
				'hermes_uk' => __('Hermes UK', $textDomain),
				'hongkong_post' => __('HongKong Post', $textDomain),
				'lasership' => __('Lasership', $textDomain),
				'lso' => __('LSO', $textDomain),
				'mondial_relay' => __('Mondial Relay', $textDomain),
				'new_zealand_post' => __('New Zealand Post (also used for Pace and CourierPost)', $textDomain),
				'newgistics' => __('Newgistics', $textDomain),
				'nippon_express' => __('Nippon Express', $textDomain),
				'ontrac' => __('OnTrac', $textDomain),
				'orangeds' => __('OrangeDS', $textDomain),
				'parcel' => __('Parcel', $textDomain),
				'posti' => __('Posti', $textDomain),
				'purolator' => __('Purolator', $textDomain),
				'rr_donnelley' => __('RR Donnelley', $textDomain),
				'russian_post' => __('Russian Post', $textDomain),
				'sendle' => __('Sendle', $textDomain),
				'skypostal' => __('SkyPostal', $textDomain),
				'stuart' => __('Stuart', $textDomain),
				'ups' => __('UPS', $textDomain),
				'usps' => __('USPS', $textDomain),
				'yodel' => __('Yodel', $textDomain),
			]
		);
	}
}
