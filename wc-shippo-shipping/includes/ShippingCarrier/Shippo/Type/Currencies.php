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

class Currencies extends Collection
{
	/**
	 * constructor
	 */
	public function __construct()
	{
		parent::__construct(
			[
				'AED' => 'AED', // United Arab Emirates Dirham
				'AFN' => 'AFN', // Afghan Afghani
				'ALL' => 'ALL', // Albanian Lek
				'AMD' => 'AMD', // Armenian Dram
				'ANG' => 'ANG', // Netherlands Antillean Guilder
				'AOA' => 'AOA', // Angolan Kwanza
				'ARS' => 'ARS', // Argentine Peso
				'AWG' => 'AWG', // Aruban Florin
				'AZN' => 'AZN', // Azerbaijani Manat
				'BAM' => 'BAM', // Bosnia-Herzegovina Convertible Mark
				'BBD' => 'BBD', // Barbadian Dollar
				'BDT' => 'BDT', // Bangladeshi Taka
				'BGN' => 'BGN', // Bulgarian Lev
				'BHD' => 'BHD', // Bahraini Dinar
				'BIF' => 'BIF', // Burundian Franc
				'BMD' => 'BMD', // Bermudan Dollar
				'BND' => 'BND', // Brunei Dollar
				'BOB' => 'BOB', // Bolivian Boliviano
				'BRL' => 'BRL', // Brazilian Real
				'BSD' => 'BSD', // Bahamian Dollar
				'BTN' => 'BTN', // Bhutanese Ngultrum
				'BWP' => 'BWP', // Botswanan Pula
				'BYN' => 'BYN', // Belarusian Ruble
				'BZD' => 'BZD', // Belize Dollar
				'CDF' => 'CDF', // Congolese Franc
				'CLP' => 'CLP', // Chilean Peso
				'CNY' => 'CNY', // Chinese Yuan
				'COP' => 'COP', // Colombian Peso
				'CRC' => 'CRC', // Costa Rican Colón
				'CUC' => 'CUC', // Cuban Convertible Peso
				'CUP' => 'CUP', // Cuban Peso
				'CVE' => 'CVE', // Cape Verdean Escudo
				'CZK' => 'CZK', // Czech Republic Koruna
				'DJF' => 'DJF', // Djiboutian Franc
				'DOP' => 'DOP', // Dominican Peso
				'DZD' => 'DZD', // Algerian Dinar
				'EGP' => 'EGP', // Egyptian Pound
				'ERN' => 'ERN', // Eritrean Nakfa
				'ETB' => 'ETB', // Ethiopian Birr
				'FJD' => 'FJD', // Fijian Dollar
				'FKP' => 'FKP', // Falkland Islands Pound
				'GEL' => 'GEL', // Georgian Lari
				'GHS' => 'GHS', // Ghanaian Cedi
				'GIP' => 'GIP', // Gibraltar Pound
				'GMD' => 'GMD', // Gambian Dalasi
				'GNF' => 'GNF', // Guinean Franc
				'GTQ' => 'GTQ', // Guatemalan Quetzal
				'GYD' => 'GYD', // Guyanaese Dollar
				'HNL' => 'HNL', // Honduran Lempira
				'HRK' => 'HRK', // Croatian Kuna
				'HTG' => 'HTG', // Haitian Gourde
				'HUF' => 'HUF', // Hungarian Forint
				'IDR' => 'IDR', // Indonesian Rupiah
				'ILS' => 'ILS', // Israeli New Shekel
				'INR' => 'INR', // Indian Rupee
				'IQD' => 'IQD', // Iraqi Dinar
				'IRR' => 'IRR', // Iranian Rial
				'ISK' => 'ISK', // Icelandic Króna
				'JMD' => 'JMD', // Jamaican Dollar
				'JOD' => 'JOD', // Jordanian Dinar
				'KES' => 'KES', // Kenyan Shilling
				'KGS' => 'KGS', // Kyrgystani Som
				'KHR' => 'KHR', // Cambodian Riel
				'KMF' => 'KMF', // Comorian Franc
				'KPW' => 'KPW', // North Korean Won
				'KRW' => 'KRW', // South Korean Won
				'KWD' => 'KWD', // Kuwaiti Dinar
				'KYD' => 'KYD', // Cayman Islands Dollar
				'KZT' => 'KZT', // Kazakhstani Tenge
				'LAK' => 'LAK', // Laotian Kip
				'LBP' => 'LBP', // Lebanese Pound
				'LKR' => 'LKR', // Sri Lankan Rupee
				'LRD' => 'LRD', // Liberian Dollar
				'LSL' => 'LSL', // Lesotho Loti
				'LYD' => 'LYD', // Libyan Dinar
				'MAD' => 'MAD', // Moroccan Dirham
				'MDL' => 'MDL', // Moldovan Leu
				'MGA' => 'MGA', // Malagasy Ariary
				'MKD' => 'MKD', // Macedonian Denar
				'MMK' => 'MMK', // Myanmar Kyat
				'MNT' => 'MNT', // Mongolian Tugrik
				'MOP' => 'MOP', // Macanese Pataca
				'MRU' => 'MRU', // Mauritanian Ouguiya
				'MUR' => 'MUR', // Mauritian Rupee
				'MVR' => 'MVR', // Maldivian Rufiyaa
				'MWK' => 'MWK', // Malawian Kwacha
				'MXN' => 'MXN', // Mexican Peso
				'MYR' => 'MYR', // Malaysian Ringgit
				'MZN' => 'MZN', // Mozambican Metical
				'NAD' => 'NAD', // Namibian Dollar
				'NGN' => 'NGN', // Nigerian Naira
				'NIO' => 'NIO', // Nicaraguan Córdoba
				'NOK' => 'NOK', // Norwegian Krone
				'NPR' => 'NPR', // Nepalese Rupee
				'OMR' => 'OMR', // Omani Rial
				'PAB' => 'PAB', // Panamanian Balboa
				'PEN' => 'PEN', // Peruvian Nuevo Sol
				'PGK' => 'PGK', // Papua New Guinean Kina
				'PHP' => 'PHP', // Philippine Peso
				'PKR' => 'PKR', // Pakistani Rupee
				'PLN' => 'PLN', // Polish Zloty
				'PYG' => 'PYG', // Paraguayan Guarani
				'QAR' => 'QAR', // Qatari Rial
				'RON' => 'RON', // Romanian Leu
				'RSD' => 'RSD', // Serbian Dinar
				'RUB' => 'RUB', // Russian Ruble
				'RWF' => 'RWF', // Rwandan Franc
				'SAR' => 'SAR', // Saudi Riyal
				'SBD' => 'SBD', // Solomon Islands Dollar
				'SCR' => 'SCR', // Seychellois Rupee
				'SDG' => 'SDG', // Sudanese Pound
				'SHP' => 'SHP', // Saint Helena Pound
				'SLL' => 'SLL', // Sierra Leonean Leone
				'SOS' => 'SOS', // Somali Shilling
				'SRD' => 'SRD', // Surinamese Dollar
				'SSP' => 'SSP', // South Sudanese Pound
				'STN' => 'STN', // São Tomé and Príncipe Dobra
				'SVC' => 'SVC', // Salvadoran Colón
				'SYP' => 'SYP', // Syrian Pound
				'SZL' => 'SZL', // Swazi Lilangeni
				'THB' => 'THB', // Thai Baht
				'TJS' => 'TJS', // Tajikistani Somoni
				'TMT' => 'TMT', // Turkmenistani Manat
				'TND' => 'TND', // Tunisian Dinar
				'TOP' => 'TOP', // Tongan Pa'anga
				'TRY' => 'TRY', // Turkish Lira
				'TTD' => 'TTD', // Trinidad and Tobago Dollar
				'TWD' => 'TWD', // New Taiwan Dollar
				'TZS' => 'TZS', // Tanzanian Shilling
				'UAH' => 'UAH', // Ukrainian Hryvnia
				'UGX' => 'UGX', // Ugandan Shilling
				'USD' => 'USD', // United States Dollar
				'UYU' => 'UYU', // Uruguayan Peso
				'UZS' => 'UZS', // Uzbekistan Som
				'VES' => 'VES', // Venezuelan Bolívar
				'VND' => 'VND', // Vietnamese Dong
				'VUV' => 'VUV', // Vanuatu Vatu
				'WST' => 'WST', // Samoan Tala
				'XAF' => 'XAF', // CFA Franc BEAC
				'XCD' => 'XCD', // East Caribbean Dollar
				'XOF' => 'XOF', // CFA Franc BCEAO
				'XPF' => 'XPF', // CFP Franc
				'YER' => 'YER', // Yemeni Rial
				'ZAR' => 'ZAR', // South African Rand
				'ZMW' => 'ZMW', // Zambian Kwacha
				'ZWL' => 'ZWL', // Zimbabwean Dollar
				'CAD' => 'CAD', // Canadian Dollar
				'EUR' => 'EUR', // Euro
				'GBP' => 'GBP', // British Pound
				'JPY' => 'JPY', // Japanese Yen
				'CHF' => 'CHF', // Swiss Franc
				'AUD' => 'AUD', // Australian Dollar
				'NZD' => 'NZD', // New Zealand Dollar
				'HKD' => 'HKD', // Hong Kong Dollar
				'SGD' => 'SGD', // Singapore Dollar
				'SEK' => 'SEK', // Swedish Krona
				'DKK' => 'DKK', // Danish Krone
			]
		);
	}
}
