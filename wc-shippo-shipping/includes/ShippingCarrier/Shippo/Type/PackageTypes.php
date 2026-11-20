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

class PackageTypes extends Collection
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
				'parcel' => __('Parcel', $textDomain),

				'couriersplease_500g_satchel' => __('CouriersPlease 500g Satchel', $textDomain),
				'couriersplease_1kg_satchel' => __('CouriersPlease 1kg Satchel', $textDomain),
				'couriersplease_3kg_satchel' => __('CouriersPlease 3kg Satchel', $textDomain),
				'couriersplease_5kg_satchel' => __('CouriersPlease 5g Satchel', $textDomain),

				'DHLeC_Irregular' => __('DHL eCommerce Irregular', $textDomain),
				'DHLeC_SM_Flats' => __('DHL eCommerce Flats', $textDomain),

				'Fastway_Australia_Satchel_A2' => __('Fastway Australia Satchel A2', $textDomain),
				'Fastway_Australia_Satchel_A3' => __('Fastway Australia Satchel A3', $textDomain),
				'Fastway_Australia_Satchel_A4' => __('Fastway Australia Satchel A4', $textDomain),
				'Fastway_Australia_Satchel_A5' => __('Fastway Australia Satchel A5', $textDomain),

				'FedEx_Envelope' => __('FedEx Envelope', $textDomain),
				'FedEx_Padded_Pak' => __('FedEx Padded Pak', $textDomain),
				'FedEx_Pak_2' => __('FedEx Small Pak', $textDomain),
				'FedEx_Pak_1' => __('FedEx Large Pak', $textDomain),
				'FedEx_XL_Pak' => __('FedEx Extra Large Pak', $textDomain),
				'FedEx_Tube' => __('FedEx Tube', $textDomain),
				'FedEx_Box_10kg' => __('FedEx 10kg Box', $textDomain),
				'FedEx_Box_25kg' => __('FedEx 25kg Box', $textDomain),
				'FedEx_Box_Small_1' => __('FedEx Small Box (S1)', $textDomain),
				'FedEx_Box_Small_2' => __('FedEx Small Box (S2)', $textDomain),
				'FedEx_Box_Medium_1' => __('FedEx Medium Box (M1)', $textDomain),
				'FedEx_Box_Medium_2' => __('FedEx Medium Box (M2)', $textDomain),
				'FedEx_Box_Large_1' => __('FedEx Large Box (L1)', $textDomain),
				'FedEx_Box_Large_2' => __('FedEx Large Box (L2)', $textDomain),
				'FedEx_Box_Extra_Large_1' => __('FedEx Extra Large Box (X1)', $textDomain),
				'FedEx_Box_Extra_Large_2' => __('FedEx Extra Large Box (X2)', $textDomain),

				'UPS_Express_Envelope' => __('UPS Express Envelope', $textDomain),
				'UPS_Express_Legal_Envelope' => __('UPS Express Legal Envelope', $textDomain),
				'UPS_Express_Box' => __('UPS Express Box', $textDomain),
				'UPS_Express_Box_Small' => __('UPS Small Express Box', $textDomain),
				'UPS_Express_Box_Medium' => __('UPS Medium Express Box', $textDomain),
				'UPS_Express_Box_Large' => __('UPS Large Express Box', $textDomain),
				'UPS_Box_10kg' => __('UPS 10kg Box', $textDomain),
				'UPS_Box_25kg' => __('UPS 25kg Box', $textDomain),
				'UPS_Express_Tube' => __('UPS Express Tube', $textDomain),
				'UPS_Express_Pak' => __('UPS Express Pak', $textDomain),
				'UPS_Laboratory_Pak' => __('UPS Laboratory Pak', $textDomain),
				'UPS_Pad_Pak' => __('UPS Pad Pak', $textDomain),
				'UPS_Pallet' => __('UPS Pallet', $textDomain),
				'UPS_MI_BPM' =>	__('UPS BPM (Mail Innovations - Domestic & International)', $textDomain),
				'UPS_MI_BPM_Flat' => __('UPS BPM Flat (Mail Innovations - Domestic & International)', $textDomain),
				'UPS_MI_BPM_Parcel' => __('UPS BPM Parcel (Mail Innovations - Domestic & International)', $textDomain),
				'UPS_MI_First_Class' =>	__('UPS First Class (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Flat' => __('UPS Flat (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Irregular' => __('UPS Irregular (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Machinable' => __('UPS Machinable (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_MEDIA_MAIL' => __('UPS Media Mail (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Parcel_Post' => __('UPS Parcel Post (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Priority' => __('UPS Priority (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Standard_Flat' => __('UPS Standard Flat (Mail Innovations - Domestic only)', $textDomain),
				'UPS_MI_Flat' => __('UPS Flat (Mail Innovations - Domestic only)', $textDomain),

				'USPS_FlatRateCardboardEnvelope' => __('USPS Flat Rate Cardboard Envelope', $textDomain),
				'USPS_FlatRateEnvelope' => __('USPS Flat Rate Envelope', $textDomain),
				'USPS_FlatRateGiftCardEnvelope' => __('USPS Flat Rate Gift Card Envelope', $textDomain),
				'USPS_FlatRateLegalEnvelope' => __('USPS Flat Rate Legal Envelope', $textDomain),
				'USPS_FlatRatePaddedEnvelope' => __('USPS Flat Rate Padded Envelope', $textDomain),
				'USPS_FlatRateWindowEnvelope' => __('USPS Flat Rate Window Envelope', $textDomain),
				'USPS_IrregularParcel' => __('USPS Irregular Parcel', $textDomain),
				'USPS_LargeFlatRateBoardGameBox' => __('USPS Large Flat Rate Board Game Box', $textDomain),
				'USPS_LargeFlatRateBox' => __('USPS Large Flat Rate Box', $textDomain),
				'USPS_APOFlatRateBox' => __('USPS APO/FPO/DPO Large Flat Rate Box', $textDomain),
				'USPS_LargeVideoFlatRateBox' => __('USPS Flat Rate Large Video Box (Int\'l only)', $textDomain),
				'USPS_MediumFlatRateBox1' => __('USPS Medium Flat Rate Box 1', $textDomain),
				'USPS_MediumFlatRateBox2' => __('USPS Medium Flat Rate Box 2', $textDomain),
				'USPS_RegionalRateBoxA1' => __('USPS Regional Rate Box A1', $textDomain),
				'USPS_RegionalRateBoxA2' => __('USPS Regional Rate Box A2', $textDomain),
				'USPS_RegionalRateBoxB1' => __('USPS Regional Rate Box B1', $textDomain),
				'USPS_RegionalRateBoxB2' => __('USPS Regional Rate Box B2', $textDomain),
				'USPS_SmallFlatRateBox' => __('USPS Small Flat Rate Box', $textDomain),
				'USPS_SmallFlatRateEnvelope' => __('USPS Small Flat Rate Envelope', $textDomain),
				'USPS_SoftPack' => __('USPS Soft Pack Padded Envelope', $textDomain),
			]
		);
	}
}
