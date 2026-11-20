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

namespace OneTeamSoftware\WC\Shipping\SetupValidation;

/**
 * Base validation items implementation
 *
 * Single source of truth for every checklist item whose validator ships
 * with the free package (API credentials, origin/return address, product
 * dimensions, shipment defaults, manufacturer info, cart rates,
 * adjustments, and advanced settings).
 * PRO version extends this with additional PRO-only items (license,
 * boxes, services, shipping labels, cron, multi vendor).
 */
class ValidationItemsBase
{
	/**
	 * Core item IDs
	 */
	public const ITEM_LICENSE = 'license';
	public const ITEM_API_CREDENTIALS = 'api_credentials';
	public const ITEM_ORIGIN_ADDRESS = 'origin_address';
	public const ITEM_RETURN_ADDRESS = 'return_address';
	public const ITEM_PRODUCTS_VALID = 'products_valid';
	public const ITEM_SHIPMENT_DEFAULTS = 'shipment_defaults';
	public const ITEM_MANUFACTURER_INFO = 'manufacturer_info';
	public const ITEM_CART_RATES = 'cart_rates';
	public const ITEM_ADJUSTMENTS = 'adjustments';
	public const ITEM_PARCEL_ADJUSTMENTS = 'parcel_adjustments';
	public const ITEM_RATE_ADJUSTMENTS = 'rate_adjustments';
	public const ITEM_ADVANCED = 'advanced';

	/**
	 * Item categories
	 */
	private const CATEGORY_ACCOUNT = 'account';
	private const CATEGORY_SETTINGS = 'settings';
	private const CATEGORY_ADVISORY = 'advisory';

	/**
	 * Plugin text domain for translations
	 */
	protected string $id;

	/**
	 * @param string $id Plugin text domain for translations
	 */
	public function __construct(string $id)
	{
		$this->id = $id;
	}

	/**
	 * Get all validation items with their configuration
	 *
	 * Contains every item backed by a validator that ships with the free
	 * package. Note: License item is added by PRO version only via ValidationItemsPro
	 *
	 * @return array<string, array{title: string, description: string, type: string, category: string, tabId?: string, statusDescriptions?: array}>
	 */
	public function getItems(): array
	{
		return [
			self::ITEM_API_CREDENTIALS => [
				'title' => __('API Settings', $this->id),
				'description' => __('Configure API credentials required for shipping rates and label generation', $this->id),
				'type' => 'api_credentials',
				'category' => self::CATEGORY_ACCOUNT,
				'tabId' => 'integration_title',
				'statusDescriptions' => [
					'pass' => __('API connected', $this->id),
					'info' => __('API connected in test mode', $this->id),
					'fail' => __('API connection failed', $this->id),
					'pending' => __('Configure API credentials', $this->id),
				],
			],
			self::ITEM_ORIGIN_ADDRESS => [
				'title' => __('From Address', $this->id),
				'description' => __('Set your ship-from address for accurate rate calculations', $this->id),
				'type' => 'origin_address',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'origin_title',
				'statusDescriptions' => [
					'pass' => __('Origin configured', $this->id),
					'fail' => __('Origin address incomplete', $this->id),
					'pending' => __('Set your ship-from address', $this->id),
				],
			],
			self::ITEM_RETURN_ADDRESS => [
				'title' => __('Return Address', $this->id),
				'description' => __('Return address for shipping labels', $this->id),
				'type' => 'return_address',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'return_address',
				'statusDescriptions' => [
					'pass' => __('Return address configured', $this->id),
					'pending' => __('Configure return address', $this->id),
				],
			],
			self::ITEM_PRODUCTS_VALID => [
				'title' => __('Product Dimensions', $this->id),
				'description' => __('Ensure your products have weight and dimensions for accurate shipping calculations', $this->id),
				'type' => 'boxes',
				'category' => self::CATEGORY_ADVISORY,
				'actionUrl' => admin_url('edit.php?post_type=product'),
				'advisory' => true, // Only shows when dimension issues detected
				'statusDescriptions' => [
					'pass' => __('Products valid', $this->id),
					'fail' => __('Some products missing dimensions', $this->id),
					'warning' => __('Some products missing dimensions', $this->id),
					'pending' => __('Check product dimensions', $this->id),
				],
			],
			self::ITEM_SHIPMENT_DEFAULTS => [
				'title' => __('Shipment Defaults', $this->id),
				'description' => __('Review recommended settings for optimal shipping experience', $this->id),
				'type' => 'shipment_defaults',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'shipment_defaults_title',
				'statusDescriptions' => [
					'pass' => __('Settings optimized', $this->id),
					'warning' => __('Recommendations available', $this->id),
					'pending' => __('Save to validate', $this->id),
				],
			],
			self::ITEM_MANUFACTURER_INFO => [
				'title' => __('Manufacturer Information', $this->id),
				'description' => __('Manufacturer details for international customs declarations', $this->id),
				'type' => 'manufacturer_info',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'manufacturer_title',
				'statusDescriptions' => [
					'pass' => __('Manufacturer configured', $this->id),
					'warning' => __('Manufacturer info incomplete', $this->id),
					'pending' => __('Save to validate', $this->id),
				],
			],
			self::ITEM_CART_RATES => [
				'title' => __('Cart Rates', $this->id),
				'description' => __('Review settings that affect which shipping rates are displayed to customers', $this->id),
				'type' => 'cart_rates',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'displaySettings_title',
				'statusDescriptions' => [
					'pass' => __('Settings optimized', $this->id),
					'fail' => __('Configuration error', $this->id),
					'warning' => __('Recommendations available', $this->id),
					'pending' => __('Save to validate', $this->id),
				],
			],
			self::ITEM_ADJUSTMENTS => [
				'title' => __('Adjustments', $this->id),
				'description' => __('Weight and price adjustment settings', $this->id),
				'type' => 'adjustments',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'adjustments_title',
				'isParent' => true,
				'statusDescriptions' => [
					'pass' => __('Adjustments configured', $this->id),
					'fail' => __('Adjustment issues detected', $this->id),
					'warning' => __('Adjustment recommendations available', $this->id),
					'pending' => __('Save to validate', $this->id),
				],
				'children' => [
					self::ITEM_PARCEL_ADJUSTMENTS => [
						'title' => __('Parcel Adjustments', $this->id),
						'description' => __('Check weight adjustment settings for potential issues', $this->id),
						'type' => 'parcel_adjustments',
						'parent' => self::ITEM_ADJUSTMENTS,
						'statusDescriptions' => [
							'pass' => __('Parcel adjustments valid', $this->id),
							'fail' => __('Parcel adjustment settings will break rates', $this->id),
							'warning' => __('Parcel adjustment settings may need review', $this->id),
							'pending' => __('Save to validate', $this->id),
						],
					],
					self::ITEM_RATE_ADJUSTMENTS => [
						'title' => __('Rate Adjustments', $this->id),
						'description' => __('Check price adjustment and filter settings for potential issues', $this->id),
						'type' => 'rate_adjustments',
						'parent' => self::ITEM_ADJUSTMENTS,
						'statusDescriptions' => [
							'pass' => __('Rate adjustments valid', $this->id),
							'fail' => __('Rate adjustment settings will break checkout', $this->id),
							'warning' => __('Rate adjustment settings may need review', $this->id),
							'pending' => __('Save to validate', $this->id),
						],
					],
				],
			],
			self::ITEM_ADVANCED => [
				'title' => __('Advanced', $this->id),
				'description' => __('Advanced plugin settings, debug mode, and cache configuration', $this->id),
				'type' => 'advanced',
				'category' => self::CATEGORY_SETTINGS,
				'tabId' => 'advanced_title',
				'statusDescriptions' => [
					'pass' => __('Settings configured', $this->id),
					'pending' => __('Review advanced settings', $this->id),
				],
			],
		];
	}

	/**
	 * Get item categories for organization
	 *
	 * @return array<string, string>
	 */
	public function getCategories(): array
	{
		return [
			self::CATEGORY_ACCOUNT => __('Account', $this->id),
			self::CATEGORY_SETTINGS => __('Settings', $this->id),
			self::CATEGORY_ADVISORY => __('Recommendations', $this->id),
		];
	}
}
