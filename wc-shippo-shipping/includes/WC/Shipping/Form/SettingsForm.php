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

namespace OneTeamSoftware\WC\Shipping\Form;

use OneTeamSoftware\LazyClassProxy\LazyClassProxy;
use OneTeamSoftware\WC\Admin\LogExporter\LogExporter;
use OneTeamSoftware\WC\Shipping\Helper\SettingsPageHelper;
use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Options\Taxonomies;
use WC_Countries;
use WP_Query;

class SettingsForm
{
	protected string $id;

	protected LazyClassProxy $countriesProxy;

	protected Taxonomies $taxonomies;

	protected LogExporter $logExporter;

	protected string $proFeatureSuffix;

	/**
	 * @var mixed[]
	 */
	protected array $proFeatureAttributes;

	/**
	 * @var mixed[]
	 */
	protected array $settings;

	protected ?string $pluginPath;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param LogExporter $logExporter
	 * @param string|null $pluginPath
	 */
	public function __construct(string $id, LogExporter $logExporter, ?string $pluginPath = null)
	{
		$this->id = $id;
		$this->countriesProxy = new LazyClassProxy('WC_Countries', WC()->countries);
		$this->taxonomies = new Taxonomies($this->id);
		$this->logExporter = $logExporter;
		$this->proFeatureSuffix = '';
		$this->proFeatureAttributes = [];
		$this->settings = [];
		$this->pluginPath = $pluginPath;
	}

	/**
	 * sets settings
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		// we want to overwrite matching settings without a recursion
		$this->settings = array_merge($this->settings, $settings);
	}

	/**
	 * sets pro feature suffix
	 *
	 * @param string $proFeatureSuffix
	 * @return void
	 */
	public function setProFeatureSuffix(string $proFeatureSuffix): void
	{
		$this->proFeatureSuffix = $proFeatureSuffix;
	}

	/**
	 * sets pro feature attributes
	 *
	 * @param array $proFeatureAttributes
	 * @return void
	 */
	public function setProFeatureAttributes(array $proFeatureAttributes): void
	{
		$this->proFeatureAttributes = $proFeatureAttributes;
	}

	/**
	 * Defines shipping method settings in ADMIN ui
	 *
	 * @return array
	 */
	public function getFields(): array
	{
		$fields = [];
		// The AI pitch is FIRST on purpose: the promo slideshow rotates the
		// `.promo` notices in DOM order, so the field that renders first is the
		// slide the merchant sees first. It is the one thing on this page that
		// is new to them.
		$fields += $this->getAiGatewayFields();
		$fields += $this->getLicenseFields();
		$fields += $this->getIntegrationFields();
		$fields += $this->getOriginFields();
		$fields += $this->getReturnAddressFields();
		$fields += $this->getShipmentDefaultsFields();
		$fields += $this->getManufacturerFields();
		$fields += $this->getShippingRatesFields();
		$fields += $this->getAdjustmentsFields();
		$fields += $this->getCarriersFields();
		// Boxes and Services are PRO features in the free edition — keep them next to the
		// other PRO sections (Labels, Automation, Multi Vendor) so PRO settings sit together.
		$fields += $this->getBoxesFields();
		$fields += $this->getServicesFields();
		$fields += $this->getShippingLabelsFields();
		$fields += $this->getAutomationFields();
		$fields += $this->getMultiVendorFields();
		$fields += $this->getGeneralFields();

		$fields = $this->applyProSectionMessaging($fields);
		$fields = $this->applyProFieldBadges($fields);

		return $this->groupFreeBeforeProWithinSections($fields);
	}

	/**
	 * returns origin form fields
	 *
	 * @param string $country
	 * @return array
	 */
	public function getOriginFields(?string $country = null): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ORIGIN_FEATURE), false)) {
			return [];
		}

		$fields = [
			'origin_title' => [
				'title' => __('Ship From', $this->id),
				'type' => 'title',
				'class' => 'tab',
				'description' => __('What is the address of the place from where parcels are going to be shipped?', $this->id),
			],
		];

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_RETURN_ADDRESS_FEATURE), false)) {
			$fields += [
				'return_address[enabled]' => [
					'title' => __('Use a Different Return Address', $this->id),
					'type' => 'checkbox',
					'class' => 'advanced-tab-field',
					'description' => __('Enable when you want to use a different return address', $this->id)
				]
			];
		}

		$fields += $this->getAddressFields('origin', $country);

		return $fields;
	}

	/**
	 * returns return address form fields
	 *
	 * @param string $country
	 * @return array
	 */
	public function getReturnAddressFields(?string $country = null): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_RETURN_ADDRESS_FEATURE), false)) {
			return [];
		}

		if (false === filter_var(($this->settings['return_address']['enabled'] ?? 'no'), FILTER_VALIDATE_BOOLEAN)) {
			return [];
		}

		$fields = [
			'return_address' => [
				'title' => __('Return Address', $this->id),
				'type' => 'title',
				'class' => 'tab advanced-tab',
				'description' => __('What is the address where parcels have to be returned to?', $this->id),
			],
		];

		$fields += $this->getAddressFields('return_address', $country);

		return $fields;
	}

	/**
	 * returns boxes form fields
	 *
	 * @return array
	 */
	public function getBoxesFields(): array
	{
		return apply_filters(HookNames::forMethod($this->id, HookNames::GET_BOXES_FORM_FIELDS), []);
	}

	/**
	 * returns carriers form fields
	 *
	 * @return array
	 */
	public function getCarriersFields(): array
	{
		if (empty($this->settings['carriers']) && empty(apply_filters(HookNames::forMethod($this->id, HookNames::GET_CARRIERS), []))) {
			return [];
		}

		return apply_filters(HookNames::forMethod($this->id, HookNames::GET_CARRIERS_FORM_FIELDS), []);
	}

	/**
	 * returns services form fields
	 *
	 * @return array
	 */
	public function getServicesFields(): array
	{
		// Always return the services form fields to ensure enableServices checkbox
		// can be properly saved even when no services are configured yet.
		// Without this, the checkbox value is not included in processed fields
		// during save, causing the old value to be preserved via array_merge.
		return apply_filters(HookNames::forMethod($this->id, HookNames::GET_SERVICES_FORM_FIELDS), []);
	}

	/**
	 * AJAX handler for getting states for a country
	 *
	 * Returns states JSON for the given country code.
	 * Used by CountryStateHandler to update state dropdowns when country changes.
	 *
	 * @return void
	 */
	public function ajaxGetStates(): void
	{
		// Verify nonce
		$nonce = sanitize_text_field(wp_unslash($_POST['nonce'] ?? ''));
		if (!wp_verify_nonce($nonce, HookNames::forMethod($this->id, HookNames::GET_STATES))) {
			wp_send_json_error(['message' => 'Invalid nonce']);
		}

		if (!current_user_can('manage_woocommerce')) {
			wp_send_json_error(['message' => 'Insufficient permissions']);
		}

		$countryCode = sanitize_text_field(wp_unslash($_POST['country'] ?? ''));

		// Initialize countriesProxy if not already initialized (can happen in AJAX context)
		if (!isset($this->countriesProxy) && function_exists('WC') && WC()->countries) {
			$this->countriesProxy = new LazyClassProxy('WC_Countries', WC()->countries);
		}

		// Get states for the country
		if (isset($this->countriesProxy)) {
			$states = $this->countriesProxy->get_states($countryCode);
		} else {
			// Fallback: initialize WC_Countries directly if proxy is unavailable
			$countries = new WC_Countries();
			$states = $countries->get_states($countryCode);
		}

		// Determine field type based on whether states exist
		$fieldType = empty($states) ? 'text' : 'select';

		wp_send_json_success([
			'states' => $states,
			'field_type' => $fieldType,
			'country' => $countryCode
		]);
	}

	/**
	 * Enqueue CountryStateHandler script for country/state dropdown functionality
	 *
	 * @return void
	 */
	public function enqueueCountryStateHandler(): void
	{
		// Only enqueue on our settings pages
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		if (!isset($_GET['page']) || strpos(sanitize_text_field(wp_unslash($_GET['page'] ?? '')), 'wc-settings') === false) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		if (!isset($_GET['tab']) || sanitize_text_field(wp_unslash($_GET['tab'])) !== 'shipping') {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		$isSection = isset($_GET['section']) && strpos(sanitize_text_field(wp_unslash($_GET['section'])), $this->id) === 0;
		$isInstance = SettingsPageHelper::isMatchingInstancePage($this->id);
		if (!$isSection && !$isInstance) {
			return;
		}

		$assetsUrl = plugin_dir_url($this->pluginPath) . 'assets/';

		$version = defined('WOOCOMMERCE_VERSION') ? WOOCOMMERCE_VERSION : '1.0.0';

		$scriptHandle = $this->id . '-country-state-handler';
		$configVar = preg_replace('/[^A-Za-z0-9_]/', '_', $this->id) . '_country_state';

		// Enqueue CountryStateHandler
		wp_enqueue_script(
			$scriptHandle,
			$assetsUrl . 'js/CountryStateHandler.js',
			['jquery', 'select2'],
			$version,
			true
		);

		// Localize CountryStateHandler with its configuration
		wp_localize_script($scriptHandle, $configVar, [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce(HookNames::forMethod($this->id, HookNames::GET_STATES)),
			'pluginId' => $this->id,
		]);

		// Add inline script to initialize CountryStateHandler after DOM ready
		$inlineScript = sprintf(
			'
			jQuery(document).ready(function($) {
				if (typeof CountryStateHandler !== "undefined" && typeof window["%1$s"] !== "undefined") {
					const handler = new CountryStateHandler($, window["%1$s"]);
					handler.init();
				}
			});
		',
			esc_js($configVar)
		);

		wp_add_inline_script($scriptHandle, $inlineScript, 'after');
	}

	/**
	 * returns Cash on Delivery fields
	 *
	 * @return array
	 */
	public function getCodFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_COD_FEATURE), false)) {
			return [];
		}

		$fields = [
			'cod' => [
				'title' => __('Cash on Delivery', $this->id) . $this->proFeatureSuffix,
				'label' => __('Request collection of the payment on delivery', $this->id),
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];

		$codMethods = apply_filters(HookNames::forMethod($this->id, HookNames::GET_COD_METHODS), []);
		if (false === empty($codMethods)) {
			$fields += [
				'cod_method' => [
					'title' => __('COD Method', $this->id) . $this->proFeatureSuffix,
					'label' => __('Method used to collect the payment', $this->id),
					'type' => 'select',
					'options' => $codMethods,
					'custom_attributes' => $this->proFeatureAttributes,
					'class' => 'advanced-tab-field',
				],
			];
		}

		return $fields;
	}

	/**
	 * Returns insurance form fields
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function getInsuranceFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_INSURANCE_FEATURE), false)) {
			return [];
		}

		return [
			'insurance' => [
				'title' => __('Include Insurance', $this->id),
				'label' => __('Add insurance fee to the shipping rate', $this->id),
				'type' => 'checkbox',
			],
		];
	}

	/**
	 * Returns tariff/HS code form fields
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function getTariffFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_TARIFF_FEATURE), false)) {
			return [];
		}

		return [
			'defaultTariff' => [
				'title' => __('Default Tariff #', $this->id),
				'type' => 'text',
				'description' => sprintf(
					// @codingStandardsIgnoreLine
					__('%sTariff number%s is required by some carriers for international shipments. It will be used to get shipping quotes unless overwritten during shipping label creation.', $this->id),
					'<a href="https://hts.usitc.gov/" target="_blank">',
					'</a>'
				),
			],
		];
	}

	/**
	 * Returns the field keys from the integration (API credentials) section.
	 * Used to identify which instance settings belong to the API credentials zone override.
	 *
	 * @return array<int, string>
	 */
	public function getIntegrationFieldKeys(): array
	{
		$integrationFields = $this->getIntegrationFields();
		$keys = [];
		foreach ($integrationFields as $key => $field) {
			if (($field['type'] ?? '') !== 'title') {
				$keys[] = $key;
			}
		}
		return $keys;
	}

	/**
	 * returns signature form fields
	 *
	 * @return array
	 */
	public function getSignatureFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_SIGNATURE_FEATURE), false)) {
			return [];
		}

		$fields = [
			'signatureSettings_title' => [
				'title' => __('Signature Settings', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('All conditions should match for signature service should be requested.', $this->id),
			],
		];

		$signatureTypes = apply_filters(HookNames::forMethod($this->id, HookNames::GET_SIGNATURE_TYPES), []);
		if (false === empty($signatureTypes)) {
			$fields += [
				'signature_type' => [
					'title' => __('Signature Type', $this->id),
					'label' => __('Display only shipping methods that support signature service', $this->id),
					'type' => 'select',
					'options' => $signatureTypes,
					'class' => 'advanced-tab-field',
				],
			];
		} else {
			$fields += [
				'signature' => [
					'title' => __('Signature Required', $this->id),
					'label' => __('Display only shipping methods that support signature service', $this->id),
					'type' => 'checkbox',
					'class' => 'advanced-tab-field',
				],
			];
		}

		$fields += [
			'signatureCondition' => [
				'title' => __('Condition', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select advanced-tab-field',
				'options' => $this->taxonomies->getOptions(),
				// @codingStandardsIgnoreLine
				'description' => __('If any of the products in the cart or a shipping package match all of these conditions, then signature service will be requested.', $this->id),
			],
			'signatureMinTotalPrice' => [
				'title' => __('Min Total', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('If cart of shipping package total is above that amount then, then signature service will be requested.', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns Alcohol form fields
	 *
	 * @return array
	 */
	public function getAlcoholFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ALCOHOL_FEATURE), false)) {
			return [];
		}

		$fields = [
			'alcoholSettings_title' => [
				'title' => __('Alcohol Settings', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure what conditions products have to match to be considered as an alcohol.', $this->id),
			],
			'alcoholCondition' => [
				'title' => __('Condition', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select advanced-tab-field',
				'options' => $this->taxonomies->getOptions(),
				// @codingStandardsIgnoreLine
				'description' => __('If any of the products in the cart or a shipping package match all of these conditions, then shipment will be marked as containing alcohol.', $this->id),
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns DRY ICE form fields
	 *
	 * @return array
	 */
	public function getDryIceFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_DRY_ICE_FEATURE), false)) {
			return [];
		}

		$fields = [
			'dryIceSettings_title' => [
				'title' => __('Dry Ice Settings', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure what conditions products have to match to be considered as a dry ice.', $this->id),
			],
			'dryIceCondition' => [
				'title' => __('Condition', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select advanced-tab-field',
				'options' => $this->taxonomies->getOptions(),
				// @codingStandardsIgnoreLine
				'description' => __('If any of the products in the cart or a shipping package match all of these conditions, then shipment will be marked as dry ice.', $this->id),
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns Saturday Delivery form fields
	 *
	 * @return array
	 */
	public function getSaturdayDeliveryFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_SATURDAY_DELIVERY_FEATURE), false)) {
			return [];
		}

		return [
			'saturday_delivery' => [
				'title' => __('Saturday Delivery', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Display only shipping rates that are eligible for Saturday delivery', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
			],
		];
	}

	/**
	 * returns Validate Address form fields
	 *
	 * @return array
	 */
	public function getValidateAddressFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ADDRESS_VALIDATION_FEATURE), false)) {
			return [];
		}

		return [
			'validateAddress' => [
				'title' => __('Validate Address', $this->id),
				// phpcs:ignore
				'label' => __('Require shipping address validation before accepting an order (additional fees may apply). Note: 1TeamSoftware is not responsible for any fees incurred.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (this.checked && !confirm(\'%s\n\n%s\n\n%s\n\n%s\')) { this.checked = false; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('You might be charged by a shipping provider for each address validation.', $this->id),
						// @codingStandardsIgnoreLine
						__('In cases when you do not have billing properly setup, live shipping rates might not be returned.', $this->id),
						__('Do you still want to enable it?', $this->id)
					),
				],
			],
		];
	}

	/**
	 * returns integration form fields
	 *
	 * @return array
	 */
	public function getIntegrationFields(): array
	{
		$fields = apply_filters(HookNames::forMethod($this->id, HookNames::GET_INTEGRATION_FORM_FIELDS), []);
		if (empty($fields)) {
			return [];
		}

		$fields = [
			'integration_title' => [
				'title' => __('API Settings', $this->id),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => __('Configure API credentials and settings required for the plugin to work with the shipping service.', $this->id),
			],
		] + $fields + $this->getSandboxFields();

		// Move PRO-gated fields to the end so free fields appear first in the UI.
		// Detects PRO fields by "PRO Version" or "Requires PRO" in their description.
		$freeFields = [];
		$proFields = [];
		foreach ($fields as $key => $field) {
			$desc = $field['description'] ?? $field['title'] ?? '';
			if (stripos($desc, 'PRO version') !== false || stripos($desc, 'Requires PRO') !== false) {
				$proFields[$key] = $field;
			} else {
				$freeFields[$key] = $field;
			}
		}

		return $freeFields + $proFields;
	}

	/**
	 * Replace the verbose per-field "(Requires PRO Version)" suffix with a compact PRO
	 * badge on the field label, for the individual PRO fields that remain in mixed
	 * sections (fully-PRO sections are already handled by applyProSectionMessaging and
	 * carry no suffix by this point). Keeps the marker consistent and unobtrusive.
	 * A no-op in the PRO edition (empty suffix).
	 *
	 * @param array<string, array> $fields
	 * @return array<string, array>
	 */
	protected function applyProFieldBadges(array $fields): array
	{
		$suffix = $this->proFeatureSuffix;
		if ('' === $suffix) {
			return $fields;
		}

		$badge = $this->getProBadgeHtml();
		$orderedKeys = array_keys($fields);
		$totalFields = count($orderedKeys);
		$result = [];
		$cursor = 0;

		while ($cursor < $totalFields) {
			$key = $orderedKeys[$cursor];
			$field = $fields[$key];
			$cursor++;

			if (!$this->isSectionTitle($field)) {
				$result[$key] = $field;
				continue;
			}

			$result[$key] = $field;

			// Fully-PRO sections already carry a section badge + description note.
			$isProSection = strpos((string) ($field['title'] ?? ''), $suffix) !== false;

			$sectionContent = [];
			while ($cursor < $totalFields && !$this->isSectionTitle($fields[$orderedKeys[$cursor]])) {
				$contentKey = $orderedKeys[$cursor];
				$sectionContent[$contentKey] = $fields[$contentKey];
				$cursor++;
			}

			$transformed = $isProSection
				? $sectionContent
				: $this->badgeSectionContent($sectionContent, $suffix, $badge);

			foreach ($transformed as $contentKey => $contentField) {
				$result[$contentKey] = $contentField;
			}
		}

		return $result;
	}

	/**
	 * Badge the PRO markers inside one (non fully-PRO) section's content. A sub-section
	 * whose inputs are all PRO gets a single badge on its sub-title; a mixed sub-section
	 * gets a badge on each individual PRO field. The verbose suffix is stripped either way.
	 *
	 * @param array<string, array> $sectionContent
	 * @param string $suffix
	 * @param string $badge
	 * @return array<string, array>
	 */
	protected function badgeSectionContent(array $sectionContent, string $suffix, string $badge): array
	{
		$blocks = [];
		$currentBlock = ['titleKey' => null, 'titleField' => null, 'fieldKeys' => []];

		foreach ($sectionContent as $key => $field) {
			if ($this->isSubTitle($field)) {
				$blocks[] = $currentBlock;
				$currentBlock = ['titleKey' => $key, 'titleField' => $field, 'fieldKeys' => []];
			} else {
				$currentBlock['fieldKeys'][$key] = $field;
			}
		}
		$blocks[] = $currentBlock;

		$result = [];

		foreach ($blocks as $block) {
			if (null === $block['titleKey'] && empty($block['fieldKeys'])) {
				continue;
			}

			$inputKeys = array_filter(
				$block['fieldKeys'],
				fn (array $field): bool => ($field['type'] ?? '') !== 'title'
			);
			$proInputCount = count(array_filter($inputKeys, fn (array $field): bool => $this->isProField($field)));
			$isEntirelyPro = count($inputKeys) > 0 && $proInputCount === count($inputKeys);

			if ($isEntirelyPro && null !== $block['titleKey']) {
				// Whole sub-section is PRO: one badge on its title, strip field suffixes.
				$result[$block['titleKey']] = $this->stripProSuffix($block['titleField'], $suffix, true, $badge);
				foreach ($block['fieldKeys'] as $fieldKey => $field) {
					$result[$fieldKey] = $this->stripProSuffix($field, $suffix, false, $badge);
				}
				continue;
			}

			// Mixed sub-section: keep its title, badge each individual PRO field.
			if (null !== $block['titleKey']) {
				$result[$block['titleKey']] = $block['titleField'];
			}
			foreach ($block['fieldKeys'] as $fieldKey => $field) {
				$result[$fieldKey] = $this->isProField($field)
					? $this->stripProSuffix($field, $suffix, true, $badge)
					: $field;
			}
		}

		return $result;
	}

	/**
	 * Remove the verbose PRO suffix from a field's title/label/description, optionally
	 * appending the compact PRO badge to the title (or label when there is no title).
	 *
	 * @param array $field
	 * @param string $suffix
	 * @param bool $withBadge
	 * @param string $badge
	 * @return array
	 */
	protected function stripProSuffix(array $field, string $suffix, bool $withBadge, string $badge): array
	{
		if (isset($field['description'])) {
			$field['description'] = str_replace($suffix, '', $field['description']);
		}

		if (isset($field['title'])) {
			$field['title'] = str_replace($suffix, '', $field['title']) . ($withBadge ? $badge : '');
			if (isset($field['label'])) {
				$field['label'] = str_replace($suffix, '', $field['label']);
			}
		} elseif (isset($field['label'])) {
			$field['label'] = str_replace($suffix, '', $field['label']) . ($withBadge ? $badge : '');
		}

		// A PRO input must not be editable in the free edition. Enforce it here so a
		// field definition that forgets the disabled attribute (e.g. "Processing time")
		// still gets locked. Existing attributes are preserved.
		if (($field['type'] ?? '') !== 'title') {
			$field['custom_attributes'] = ($field['custom_attributes'] ?? []) + $this->proFeatureAttributes;
		}

		return $field;
	}

	/**
	 * The compact PRO badge markup, reusing the upgrade URL embedded in the PRO suffix.
	 * Empty in the PRO edition.
	 *
	 * @return string
	 */
	protected function getProBadgeHtml(): string
	{
		if ('' === $this->proFeatureSuffix) {
			return '';
		}

		if (preg_match('/href="([^"]+)"/', $this->proFeatureSuffix, $matches)) {
			return sprintf(
				' <a class="ots-pro-badge" href="%s" target="_blank" rel="noopener">%s</a>',
				esc_url($matches[1]),
				__('PRO', $this->id)
			);
		}

		return '';
	}

	/**
	 * For a fully-PRO section (its title carries the PRO suffix), consolidate the PRO
	 * messaging: append the linked "(Requires PRO Version)" note to the section
	 * description once, strip the now-redundant per-field suffixes, and make sure every
	 * input in the section is disabled. Keeps the suffix on the section title so the
	 * accordion still renders its PRO badge. A no-op in the PRO edition (empty suffix).
	 *
	 * @param array<string, array> $fields
	 * @return array<string, array>
	 */
	protected function applyProSectionMessaging(array $fields): array
	{
		$suffix = $this->proFeatureSuffix;
		if ('' === $suffix) {
			return $fields;
		}

		$orderedKeys = array_keys($fields);
		$totalFields = count($orderedKeys);
		$result = [];
		$cursor = 0;

		while ($cursor < $totalFields) {
			$key = $orderedKeys[$cursor];
			$field = $fields[$key];
			$cursor++;

			$isProSection = $this->isSectionTitle($field)
				&& strpos((string) ($field['title'] ?? ''), $suffix) !== false;

			if (!$isProSection) {
				$result[$key] = $field;
				continue;
			}

			// One PRO message + link in the section description (idempotent).
			$description = (string) ($field['description'] ?? '');
			if (strpos($description, $suffix) === false) {
				$field['description'] = $description . $suffix;
			}
			$result[$key] = $field;

			// Strip per-field suffixes and lock every input until the next section.
			while ($cursor < $totalFields && !$this->isSectionTitle($fields[$orderedKeys[$cursor]])) {
				$sectionKey = $orderedKeys[$cursor];
				$sectionField = $fields[$sectionKey];
				$cursor++;

				if (isset($sectionField['title'])) {
					$sectionField['title'] = str_replace($suffix, '', $sectionField['title']);
				}
				if (isset($sectionField['label'])) {
					$sectionField['label'] = str_replace($suffix, '', $sectionField['label']);
				}
				// Strip per-field descriptions too — the section already carries one PRO
				// note, so repeating it on every field's description is just noise.
				if (isset($sectionField['description'])) {
					$sectionField['description'] = str_replace($suffix, '', $sectionField['description']);
				}
				if (($sectionField['type'] ?? '') !== 'title') {
					$sectionField['custom_attributes'] = ($sectionField['custom_attributes'] ?? []) + $this->proFeatureAttributes;
				}

				$result[$sectionKey] = $sectionField;
			}
		}

		return $result;
	}

	/**
	 * Group free content before PRO content within every section.
	 *
	 * Sections are delimited by 'tab' titles. Within a section the content is split
	 * into blocks — a non-tab sub-title plus the fields that follow it; fields before
	 * the first sub-title form a leading block. Two stable passes keep free and PRO
	 * content from interleaving:
	 *   1. inside each block, free fields are ordered before PRO fields;
	 *   2. inside each section, blocks that are entirely PRO move below blocks that
	 *      contain any free field.
	 * The section header and every sub-title stay attached to their own content.
	 *
	 * @param array<string, array> $fields
	 * @return array<string, array>
	 */
	protected function groupFreeBeforeProWithinSections(array $fields): array
	{
		$orderedKeys = array_keys($fields);
		$totalFields = count($orderedKeys);
		$result = [];
		$cursor = 0;

		while ($cursor < $totalFields) {
			$currentKey = $orderedKeys[$cursor];
			$currentField = $fields[$currentKey];

			// Content before the first section (unexpected) is kept untouched.
			if (!$this->isSectionTitle($currentField)) {
				$result[$currentKey] = $currentField;
				$cursor++;
				continue;
			}

			// Emit the section header unchanged, then collect its content.
			$result[$currentKey] = $currentField;
			$cursor++;

			$sectionContent = [];
			while ($cursor < $totalFields && !$this->isSectionTitle($fields[$orderedKeys[$cursor]])) {
				$contentKey = $orderedKeys[$cursor];
				$sectionContent[$contentKey] = $fields[$contentKey];
				$cursor++;
			}

			foreach ($this->groupSectionContent($sectionContent) as $groupedKey => $groupedField) {
				$result[$groupedKey] = $groupedField;
			}
		}

		return $result;
	}

	/**
	 * Reorder a single section's content so free blocks/fields come before PRO ones.
	 *
	 * @param array<string, array> $sectionContent
	 * @return array<string, array>
	 */
	protected function groupSectionContent(array $sectionContent): array
	{
		$blocks = [];
		$currentBlock = ['titleKey' => null, 'titleField' => null, 'fieldKeys' => []];

		foreach ($sectionContent as $key => $field) {
			if ($this->isSubTitle($field)) {
				$blocks[] = $currentBlock;
				$currentBlock = ['titleKey' => $key, 'titleField' => $field, 'fieldKeys' => []];
			} else {
				$currentBlock['fieldKeys'][$key] = $field;
			}
		}
		$blocks[] = $currentBlock;

		$freeBlocks = [];
		$proBlocks = [];

		foreach ($blocks as $block) {
			if (null === $block['titleKey'] && empty($block['fieldKeys'])) {
				continue;
			}

			// Pass 1: within the block, free fields before PRO fields (stable).
			$freeFieldKeys = [];
			$proFieldKeys = [];
			foreach ($block['fieldKeys'] as $fieldKey => $field) {
				if ($this->isProField($field)) {
					$proFieldKeys[$fieldKey] = $field;
				} else {
					$freeFieldKeys[$fieldKey] = $field;
				}
			}
			$block['fieldKeys'] = $freeFieldKeys + $proFieldKeys;

			// A block is PRO only when it has no free field and is itself PRO-marked.
			$titleIsPro = null !== $block['titleField'] && $this->isProField($block['titleField']);
			$isProBlock = empty($freeFieldKeys) && (!empty($proFieldKeys) || $titleIsPro);

			if ($isProBlock) {
				$proBlocks[] = $block;
			} else {
				$freeBlocks[] = $block;
			}
		}

		$ordered = [];
		foreach (array_merge($freeBlocks, $proBlocks) as $block) {
			if (null !== $block['titleKey']) {
				$ordered[$block['titleKey']] = $block['titleField'];
			}
			foreach ($block['fieldKeys'] as $fieldKey => $field) {
				$ordered[$fieldKey] = $field;
			}
		}

		return $ordered;
	}

	/**
	 * @param array $field
	 * @return bool True when the field marks a top-level section (a 'tab' title).
	 */
	protected function isSectionTitle(array $field): bool
	{
		return ($field['type'] ?? '') === 'title' && $this->fieldClassContains($field, 'tab');
	}

	/**
	 * @param array $field
	 * @return bool True when the field is a sub-section title (a non-tab title).
	 */
	protected function isSubTitle(array $field): bool
	{
		return ($field['type'] ?? '') === 'title' && !$this->fieldClassContains($field, 'tab');
	}

	/**
	 * @param array $field
	 * @param string $token
	 * @return bool True when the field's class attribute contains the given token.
	 */
	protected function fieldClassContains(array $field, string $token): bool
	{
		$classes = preg_split('/\s+/', trim((string) ($field['class'] ?? '')));
		return in_array($token, $classes, true);
	}

	/**
	 * @param array $field
	 * @return bool True when the field is gated behind the PRO edition.
	 */
	protected function isProField(array $field): bool
	{
		$haystack = ($field['title'] ?? '') . ' ' . ($field['label'] ?? '') . ' ' . ($field['description'] ?? '');
		if (stripos($haystack, 'Requires PRO') !== false || stripos($haystack, 'PRO Version') !== false) {
			return true;
		}

		return ($field['custom_attributes']['disabled'] ?? '') === 'yes';
	}

	/**
	 * returns general form fields
	 *
	 * @return array
	 */
	protected function getGeneralFields(): array
	{
		$fields = [
			'advanced_title' => [
				'title' => __('Advanced', $this->id),
				'type' => 'title',
				'class' => 'tab',
				'description' => __('Advanced plugin settings, debug mode, and cache configuration.', $this->id),
			],

			/*
			'troubleshootingTips_title' => [
				'description' => sprintf(
					'
					<div class="oneteamsoftware notice notice-warning inline">
					<h3>%s</h3>
					<p>%s</p>
					<ol>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
						<li>%s</li>
					</ol>
					<p>%s</p>
					</div>
					',
					__('Troubleshooting Tips', $this->id),
					// @codingStandardsIgnoreLine
					__('If you do not see shipping rates in the cart or have issues creating shipping labels then:', $this->id),
					// @codingStandardsIgnoreLine
					__('Save settings and look at the top for any possible validation errors displayed in the red container above', $this->id),
					// @codingStandardsIgnoreLine
					__('Enable Validate Products and save the settings, then check for validation errors', $this->id),
					// @codingStandardsIgnoreLine
					__('Enable Debug Mode, uncheck Use Cache and perform operation at question, then look for error messages in the cart and generated log file', $this->id),
					// @codingStandardsIgnoreLine
					__('Verify that all API/Token keys you have used are correct and active', $this->id),
					// @codingStandardsIgnoreLine
					__('Verify that all products have dimensions and weight set', $this->id),
					// @codingStandardsIgnoreLine
					__('To see rates in the cart make sure that Live Shipping Rates feature of the plugin is enabled', $this->id),
					// @codingStandardsIgnoreLine
					__('Try unchecking Signature Service and Include Insurance', $this->id),
					// @codingStandardsIgnoreLine
					__('If you\'ve enabled Shipping Zones feature of the plugin then make sure to add plugin to the relevant Shipping Zones', $this->id),
					// @codingStandardsIgnoreLine
					__('Disable other shipping plugins and observe if it will make any difference', $this->id),
					// @codingStandardsIgnoreLine
					__('If after all that issue still persists, then send us screenshots of the issue along with the contents of the generated log file, when debug was enabled, and we will help you to resolve the issue.', $this->id)
				),
				'type' => 'title',
			],
			*/
			'documentation_title' => [
				'description' => sprintf(
					// @codingStandardsIgnoreLine
					'<div class="oneteamsoftware notice notice-info inline promo">
						<p><strong>%s</strong></p>
						<li>%s <a href="https://1teamsoftware.com/documentation/%s/" target="_blank">%s</a></li>
						<li>%s <a href="%s" target="_blank">%s</a></li>
					</div>',
					__('How to get started?', $this->id),
					__('Learn how to configure and use this plugin.', $this->id),
					preg_replace('/wc-|-pro|-v\d+/', '', $this->id),
					__('Click here to read documentation.', $this->id),
					__(
						'Streamline your installation process and save valuable time by using our "hands off" installation service.',
						$this->id
					),
					'https://1teamsoftware.com/product/installation-of-shipping-labels-plugin/',
					__('Get started now!', $this->id)
				),
				'type' => 'title'
			],
		];

		$fields += $this->getPromoFields();
		$fields += $this->getStoreFields();
		$fields += $this->getWarehouseFields();
		$fields += $this->getGeneralSettingFields();

		return $fields;
	}

	/**
	 * returns adjustments form fields
	 *
	 * @return array
	 */
	protected function getAdjustmentsFields(): array
	{
		$fields = [
			'adjustments_title' => [
				'title' => __('Adjustments', $this->id),
				'type' => 'title',
				'class' => 'tab advanced-tab',
				'description' => __('Customize and set adjustments for both parcels and pricing.', $this->id), // phpcs: ignore
			],
		];

		$fields += $this->getParcelAdjustmentsFields();
		$fields += $this->getPriceAdjustmentsFields();

		return $fields;
	}

	/**
	 * returns shipping labels form fields
	 *
	 * @return array
	 */
	protected function getShippingLabelsFields(): array
	{
		$fields = [
			'shipping_labels_title' => [
				'title' => __('Labels', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				'class' => 'tab advanced-tab',
				'description' => __('Adjust the preferences that will be applied when printing individual labels or multiple labels in a batch.', $this->id), // @codingStandardsIgnoreLine
			],
		];

		$fields += $this->getPdfPrintSettingsFields();
		$fields += $this->getPurchasePostageFields();
		$fields += $this->getBulkPurchasePostageFields();

		return $fields;
	}

	/**
	 * returns protomtional fields
	 *
	 * @return array
	 */
	protected function getPromoFields(): array
	{
		$fields = [];

		if (false === is_plugin_active('wc-instant-shipping-labels-pro/wc-instant-shipping-labels-pro.php')) {
			$fields += [
				'wc-instant-shipping-labels-pro_link' => [
					'type' => 'title',
					'description' => sprintf(
						// @codingStandardsIgnoreLine
						'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
						// @codingStandardsIgnoreLine
						__('Transform your order fulfillment process! Instantly purchase and email shipping labels right after an order is placed!', $this->id),
						'https://1teamsoftware.com/product/woocommerce-instant-shipping-labels/',
						__('Instant Shipping Labels', $this->id),
						// @codingStandardsIgnoreLine
						__('This powerful add-on can instantly purchase shipping labels for admins and return labels for customers, emailing them automatically. Don’t miss out on this game-changer!', $this->id)
					)
				]
			];
		}

		if (false === is_plugin_active('wc-free-shipping-per-package-pro/wc-free-shipping-per-package-pro.php')) {
			$fields += [
				'free_shipping_per_package_link' => [
					'type' => 'title',
					'description' => sprintf(
						// @codingStandardsIgnoreLine
						'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
						__('Need a Better Free Shipping Solution?', $this->id),
						'https://1teamsoftware.com/product/woocommerce-free-shipping-per-package-pro/',
						__('Free Shipping Per Package PRO', $this->id),
						__('plugin will allow you to define advanced Free Shipping scenarios.', $this->id)
					),
				],
			];
		}

		if (false === is_plugin_active('wc-flexible-shipping-per-package-pro/wc-flexible-shipping-per-package-pro.php')) {
			$fields += [
				'flexible_shipping_per_package_link' => [
					'type' => 'title',
					'description' => sprintf(
						// @codingStandardsIgnoreLine
						'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
						__('Need Fallback Shipping Methods Solution?', $this->id),
						'https://1teamsoftware.com/product/woocommerce-flexible-shipping-per-package-pro/',
						__('Flexible Shipping Per Package PRO', $this->id),
						// @codingStandardsIgnoreLine
						__('plugin will allow you to define fallback shipping methods when API service is down.', $this->id)
					),
				],
			];
		}

		$fields += $this->getWcfmPromoFields();
		$fields += $this->getDokanPromoFields();

		return $fields;
	}

	/**
	 * returns automations fields
	 *
	 * @return array
	 */
	protected function getAutomationFields(): array
	{
		$fields = [
			'automation_title' => [
				'title' => __('Automation', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				'class' => 'tab advanced-tab',
				'description' => __('Configure automation settings that will be used to automate the shipping process.', $this->id),
			],
		];

		$fields += $this->getGetShipmentFields();
		$fields += $this->getEmailNotificationsFields();
		$fields += $this->getCreateOrderFields();
		$fields += $this->getGetShipmentsFields();

		return $fields;
	}

	/**
	 * returns multi vendor fields
	 *
	 * @return array
	 */
	protected function getMultiVendorFields(): array
	{
		$fields = [
			'multi_vendor_title' => [
				'title' => __('Multi Vendor', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				'class' => 'tab advanced-tab',
				// @codingStandardsIgnoreLine
				'description' => __('Configure multi vendor settings that will be used to integrate with supported multivendor marketplace plugins.', $this->id) . $this->proFeatureSuffix,
			],

			'useVendorSettings' => [
				'title' => __('Use Vendor Settings', $this->id),
				'type' => 'checkbox',
				// @codingStandardsIgnoreLine
				'label' => __('Use vendor settings when printing shipping labels or exporting orders as an admin.', $this->id),
				'custom_attributes' => $this->proFeatureAttributes,
			]
		];

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_USE_SELLER_ADDRESS_FEATURE), false)) {
			$fields += [
				'useSellerAddress' => [
					'title' => __('Use Vendor Address', $this->id),
					'type' => 'checkbox',
					// @codingStandardsIgnoreLine
					'label' => __('Use Vendor\'s address as a FROM address for shipping rate quoting', $this->id),
					'custom_attributes' => [
						'onchange' => sprintf(
							'if (this.checked && !confirm(\'%s\n\n%s\n\n%s\n\n%s\')) { this.checked = false; }',
							__('WARNING!!!', $this->id),
							// @codingStandardsIgnoreLine
							__('It will only work if you have one of supported multivendor marketplace plugins enabled.', $this->id),
							// @codingStandardsIgnoreLine
							__('Vendors should have a valid address configured before shipping rates can be displayed.', $this->id),
							__('Do you still want to enable it?', $this->id)
						),
					] + $this->proFeatureAttributes,
				],
			];

			if (false === is_plugin_active('wc-shipping-packages/wc-shipping-packages.php')) {
				$fields += [
					'wc-shipping-packages_link' => [
						'type' => 'title',
						'description' => sprintf(
							// @codingStandardsIgnoreLine
							'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
							__('Do you want to charge separate shipping for each vendor?', $this->id),
							'https://1teamsoftware.com/product/woocommerce-shipping-packages/',
							__('Shipping Packages', $this->id),
							// @codingStandardsIgnoreLine
							__('plugin will arrange products, based on Group By condition into packages and each package will have its own shipping method selection in the cart and checkout pages.', $this->id)
						)
					]
				];
			}
		}

		return $fields;
	}

	/**
	 * returns fields for manufacturer information
	 *
	 * @return array
	 */
	protected function getManufacturerFields(): array
	{
		$fields = [];

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_MANUFACTURER_FEATURE), false)) {
			$fields += [
				'manufacturer_title' => [
					'title' => __('Manufacturer Information', $this->id),
					'type' => 'title',
					'class' => 'tab',
					'description' => __(
						'Default manufacturer information used for customs declarations (Required by Some Carriers)',
						$this->id
					),
				],
				'defaultManufacturerName' => [
					'title' => __('Manufacturer Name', $this->id),
					'type' => 'text',
					'description' => __('Name of the manufacturer or company that produced the goods', $this->id),
				],
				'defaultManufacturerAddress1' => [
					'title' => __('Manufacturer Address 1', $this->id),
					'type' => 'text',
					'description' => __('Primary address line of the manufacturer', $this->id),
				],
				'defaultManufacturerAddress2' => [
					'title' => __('Manufacturer Address 2', $this->id),
					'type' => 'text',
					'description' => __('Secondary address line of the manufacturer (optional)', $this->id),
				],
				'defaultManufacturerCity' => [
					'title' => __('Manufacturer City', $this->id),
					'type' => 'text',
					'description' => __('City where the manufacturer is located', $this->id),
				],
				'defaultManufacturerProvinceCode' => [
					'title' => __('Manufacturer Province/State', $this->id),
					'type' => 'text',
					'description' => __('Province or state code of the manufacturer (e.g., ON, CA)', $this->id),
				],
				'defaultManufacturerPostalCode' => [
					'title' => __('Manufacturer Postal Code', $this->id),
					'type' => 'text',
					'description' => __('Postal or ZIP code of the manufacturer', $this->id),
				],
				'defaultManufacturerCountryCode' => [
					'title' => __('Manufacturer Country', $this->id),
					'type' => 'select',
					'options' => $this->countriesProxy->get_countries(),
					'description' => __('Country where the goods were manufactured', $this->id),
				],
				'defaultManufacturer' => [
					'title' => __('Manufacturer Website', $this->id),
					'type' => 'text',
					'description' => __('Manufacturer Website URL (Required by Some Carriers)', $this->id),
				],
			];
		}

		return $fields;
	}

	/**
	 * returns shipment defaults form fields
	 *
	 * @return array
	 */
	protected function getShipmentDefaultsFields(): array
	{
		$fields = [
			'shipment_defaults_title' => [
				'title' => __('Shipment Defaults', $this->id),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => __('Configure default settings that will be used to request a shipping quote, create shipment and purchase postage.', $this->id),
			],
			'customsSettings_title' => [
				'title' => __('Customs', $this->id),
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure customs declaration, tariff and shipment description settings.', $this->id),
			],
			'defaultShipmentDescription' => [
				'title' => __('Shipment Description', $this->id),
				'type' => 'text',
				'description' => __('This description will be used by default, but can be overwritten.', $this->id),
				'class' => 'advanced-tab-field',
			],
		];

		$fields += $this->getDefaultContentsFields();
		$fields += $this->getDefaultTariffFields();
		$fields += $this->getDefaultServicesFields();
		$fields += $this->getReturnServicesFields();
		$fields += $this->getAddressValidationFields();
		$fields += $this->getProductCombineFields();
		$fields += $this->buildInsuranceSettingsFields();
		$fields += $this->buildSaturdayDeliverySettingsFields();
		$fields += $this->getHoldForPickupFields();
		$fields += $this->getCodTitleFields();
		$fields += $this->getCodFields();
		$fields += $this->getShipmentExtraFields();
		$fields += $this->getDefaultDimensionWeightFields();

		return $fields;
	}

	/**
	 * returns shipment extra form fields
	 *
	 * @return array
	 */
	protected function getShipmentExtraFields(): array
	{
		$fields = [];

		if (
			apply_filters(HookNames::forMethod($this->id, HookNames::HAS_CREATE_MANIFEST_FEATURE), false) &&
			!is_plugin_active('wc-shipping-manifests-pro/wc-shipping-manifests-pro.php')
		) {
			$fields += [
				'shipping_manifests_link' => [
					'type' => 'title',
					'description' => sprintf(
						// @codingStandardsIgnoreLine
						'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
						__('Need Manifests?', $this->id),
						'https://1teamsoftware.com/product/woocommerce-shipping-manifests-pro/',
						__('Shipping Manifests PRO', $this->id),
						__('plugin will group shipments into batches and let you print manifests for them.', $this->id)
					),
				],
			];
		}

		$fields += $this->getSignatureFields();
		$fields += $this->getMediaMailFields();
		$fields += $this->getAlcoholFields();
		$fields += $this->getDryIceFields();

		return $fields;
	}

	/**
	 * returns plugin settings form fields
	 *
	 * @return array
	 */
	protected function getGeneralSettingFields(): array
	{
		$fields = [];

		$fields += [
			'debug' => [
				'title' => __('Debug Mode', $this->id),
				'label' => __('Log plugin activities', $this->id),
				'description' => sprintf(
					'<strong>%s</strong><br/> %s <a href="https://www.loom.com/" target="_blank">loom.com</a>, %s 
					<a href="%s" target="_blank">%s</a> %s <a href="%s" target="_blank">%s</a> %s.',
					__('Do you experience any issues?', $this->id),
					__('Enable a debug mode, reproduce the issue, while recording screen with', $this->id),
					__('then', $this->id),
					$this->logExporter->getExportUrl(),
					__('click to download a log file', $this->id),
					__('and send it via our', $this->id),
					'https://1teamsoftware.com/contact-us/',
					__('contact form', $this->id),
					__('with the detailed description of the issue', $this->id),
				),
				'type' => 'checkbox',
			],

			'displayAdvancedSettings' => [
				'title' => __('Advanced Settings', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Show advanced tabs (Automation, Adjustments, Labels, Multi Vendor)', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tabs-toggle',
			],

			'cache' => [
				'title' => __('Use Cache', $this->id),
				'label' => __('Enable caching of API responses', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Caching improves performance and helps to reduce API usage by preventing duplicate requests to the service. You can try to disable it for debug purposes.', $this->id),
			],
			'cacheExpirationInSecs' => [
				'title' => __('Cache Expiration (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Found rates, addresses, parcels, customs info will cached for a given amount of seconds and help to reduce number of required API requests. For production we recommend to set this value for at least a few days.', $this->id),
			],
			'timeout' => [
				'title' => __('Request Timeout (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Defines for how long plugin should wait for a response after API request has been sent.', $this->id),
			],
			'validateProducts' => [
				'title' => __('Validate Products', $this->id),
				'label' => __('Audit product weight and dimensions', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Checks that products have weight and dimensions set for accurate shipping rates. Runs in the background and never blocks saving settings.', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns sandbox fields
	 *
	 * @return array
	 */
	protected function getSandboxFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_SANDBOX_FEATURE), false)) {
			return [];
		}

		$fields = [
			'sandbox' => [
				'title' => __('Sandbox Mode', $this->id),
				'label' => __('Test plugin settings without buying postage.', $this->id),
				'type' => 'checkbox',
				'description' => __('Plugin will use Sandbox / Test API credentials.', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns bulk purchase postage workflow form fields
	 *
	 * @return array
	 */
	protected function getBulkPurchasePostageFields(): array
	{
		$fields = [
			'bulkPurchasePostage_title' => [
				'title' => __('Print Bulk Shipping Labels', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure ability to create shipments and buy shipping labels in bulk from Admin Orders. In this case, all products are expected to be shipped in one parcel.', $this->id),
			],
			'enableBulkShipmentCreation' => [
				'title' => __('Enable / Disable', $this->id),
				'label' => __('Enable bulk shipment creation and postage purchase', $this->id),
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes
			],
			'useServiceSettingsForBulkShipmentCreation' => [
				'title' => __('Use Service Settings', $this->id),
				'label' => __('Limit service selection based on Service Settings of the plugin', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_CREATE_SHIPMENT_FEATURE), false)) {
			$fields += [
				'requireToBulkCreateShipments' => [
					'title' => __('Require to Create Shipment', $this->id),
					'label' => __('Create shipment before allowing to buy and print shipping label', $this->id),
					'type' => 'checkbox',
					'class' => 'advanced-tab-field',
					'custom_attributes' => $this->proFeatureAttributes
				],
			];
		}

		$fields += [
			'requireToBulkPurchasePostage' => [
				'title' => __('Require to Buy Shipping Label', $this->id),
				'label' => __('Buy shipping label as a separate step before allowing to print it', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		$fields += [
			'requireToBulkPurchaseNewPostage' => [
				'title' => __('Always Buy a New Shipping Label', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Buy new shipping label when order has previously created shipments and other purchase workflow steps are disabled', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns purchase postage workflow form fields
	 *
	 * @return array
	 */
	protected function getPurchasePostageFields(): array
	{
		$fields = [
			'printShippingLabel_title' => [
				'title' => __('Print Shipping Label', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure required manual steps before we will attempt to purchase postage for the shipment.', $this->id),
			],
			'allowMultipleShipments' => [
				'title' => __('Allow Multiple Shipments', $this->id),
				'label' => __('Allow creation of the multiple shipments for the same order', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_CREATE_SHIPMENT_FEATURE), false)) {
			$fields += [
				'requireToCreateShipment' => [
					'title' => __('Require to Create Shipment', $this->id),
					'label' => __('Create shipment before allowing to buy and print shipping label', $this->id)
						. $this->proFeatureSuffix,
					'type' => 'checkbox',
					'class' => 'advanced-tab-field',
					'custom_attributes' => $this->proFeatureAttributes
				],
			];
		}

		$fields += [
			'requireToPurchasePostage' => [
				'title' => __('Require to Buy Shipping Label', $this->id),
				'label' => __('Buy shipping label as a separate step before allowing to print it', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		$fields += [
			'requireToFetchShippingRates' => [
				'title' => __('Require to Get A Quote', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Request shipping rates quote before allowing to create a shipment and buy shipping label', $this->id . $this->proFeatureSuffix),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		$fields += [
			'requireToConfirmShipmentDetails' => [
				'title' => __('Require to Confirm Shipment Details', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Display confirmation dialog with the shipment details before allowing to create shipment or buy shipping label', $this->id . $this->proFeatureSuffix),
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		$fields += $this->getLabelFormatFields();

		return $fields;
	}

	/**
	 * returns a list of supported label formats
	 *
	 * @return array
	 */
	protected function getLabelFormatFields(): array
	{
		$labelFormats = apply_filters(HookNames::forMethod($this->id, HookNames::GET_LABEL_FORMATS), []);
		if (empty($labelFormats)) {
			return [];
		}

		$fields = [
			'label_format' => [
				'title' => __('Label Format', $this->id),
				// @codingStandardsIgnoreLine
				'description' => __('File format used to generate shipping labels', $this->id) . $this->proFeatureSuffix,
				'type' => 'select',
				'options' => $labelFormats,
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns default contents form fields
	 *
	 * @return array
	 */
	protected function getDefaultContentsFields(): array
	{
		$contentTypes = apply_filters(HookNames::forMethod($this->id, HookNames::GET_CONTENT_TYPES), []);
		if (empty($contentTypes)) {
			return [];
		}

		$fields = [
			'defaultContents' => [
				'title' => __('Contents', $this->id),
				'type' => 'select',
				'options' => $contentTypes,
				'description' => __('Selected contents will be used in customs declaration', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];

		return $fields;
	}

	/**
	 * returns pdf print settings form fields
	 *
	 * @return array
	 */
	protected function getPdfPrintSettingsFields(): array
	{
		$fields = [
			'pdfAutoPrint' => [
				'title' => __('Auto Print', $this->id),
				'type' => 'checkbox',
				// @codingStandardsIgnoreLine
				'label' => __('Add script to generated PDF documents, which will trigger printing upon opening with supported viewers', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
			'pdfAutoPrintDialog' => [
				'title' => __('Printer Dialog', $this->id),
				'type' => 'checkbox',
				'label' => __('Display printer settings dialog before submiting a printer job', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];

		return $fields;
	}

	/**
	 * returns get shipments form fields
	 *
	 * @return array
	 */
	protected function getGetShipmentsFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_GET_SHIPMENTS_FEATURE), false)) {
			return [];
		}

		$fields = [
			'importShipmentsSettings_title' => [
				'title' => __('Import Shipments', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('If you create shipping labels in the Dashboard of the service provider, then you can configure settings of auto importing of these shipments into WooCommerce Orders here.', $this->id),
			],
			'importShipmentsEnabled' => [
				'title' => __('Enable / Disable', $this->id),
				'label' => __('Enable auto import of shipments feature', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes
			],
			'importShipmentsCronTaskInterval' => [
				'title' => __('Run Import Shipments Interval (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('How often in seconds import shipments job should be executed. It usually depends on how often you create shipments.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
			'importShipmentsMaxLimit' => [
				'title' => __('Max Shipments At Once', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('How many shipments do you usually create in the inverval configured above?', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => array_replace_recursive(['step' => 1, 'min' => 1, 'max' => 1000], $this->proFeatureAttributes)
			],
		];

		return $fields;
	}

	/**
	 * returns create order form fields
	 *
	 * @return array
	 */
	protected function getCreateOrderFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_CREATE_ORDER_FEATURE), false)) {
			return [];
		}

		$fields = [
			'createOrderSettings_title' => [
				'title' => __('Export Orders', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure settings for auto exporting of the new WooCommerce Orders into the service provider here.', $this->id),
			],
			'createOrderEnabled' => [
				'title' => __('Enable / Disable', $this->id),
				'label' => __('Enable auto export of new orders feature', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes,
			],
		];

		$fields += $this->getExportOrdersFields();

		$fields += [
			'createOrderForStatuses' => [
				'title' => __('Export Order Statuses', $this->id),
				'type' => 'multiselect',
				'options' => $this->getOrderStatuses(),
				'class' => 'wc-enhanced-select',
				'description' => __('Define the order statuses you wish to export.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => array_merge(
					['data-placeholder' => __('Select Order Statuses', $this->id)],
					$this->proFeatureAttributes
				),
			],
			'createOrderCronTaskInterval' => [
				'title' => __('Run Export Orders Interval (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('How often in seconds export orders job should be executed. It usually depends on how many orders your store receives.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes,
			],
			'createOrderDelayBetweenAttempts' => [
				'title' => __('Delay Between Attemps (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('The time plugin should wait before attempting to export the same order when last attempt has failed. It is recommended for it to be greater than Run Export Orders Interval.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
			'createOrderMaxLimit' => [
				'title' => __('Max Orders At Once', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'description' => __('How many orders should be exported at once?', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => array_merge(['step' => 1, 'min' => 1, 'max' => 1000], $this->proFeatureAttributes),
			],
		];

		return $fields;
	}

	/**
	 * returns export orders fields
	 *
	 * @return array
	 */
	protected function getExportOrdersFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_CREATE_ORDER_FOR_SHIPMENT_FEATURE), false)) {
			return [];
		}

		$fields = [
			'exportOrders' => [
				'type' => 'checkbox',
				'title' => __('Export Orders for Labels', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Create orders in shipping service provider before printing shipping labels.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes,
			],
		];

		return $fields;
	}

	/**
	 * returns email notifications form fields
	 *
	 * @return array
	 */
	protected function getEmailNotificationsFields(): array
	{
		$statuses = apply_filters(HookNames::forMethod($this->id, HookNames::GET_STATUSES), []);

		$fields = [
			'emailNotifications_title' => [
				'title' => __('Email Notifications', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure when shipment status updates should be emailed to the customers.', $this->id),
			],
			'notifyForStatus' => [
				'title' => __('Notify for Statuses', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select',
				'options' => array_replace_recursive(['any' => __('Any', $this->id)], $statuses),
				// @codingStandardsIgnoreLine
				'description' => __('Email with tracking status update will be sent to the customers when shipment status will change to one of the listed values.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
			'autoCompleteOrders_title' => [
				'title' => __('Orders Auto Completion', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure for what shipment statuses order should be automatically marked as completed.', $this->id),
			],
			'completeOrderForStatuses' => [
				'title' => __('Complete Order for Statuses', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select',
				'options' => $statuses,
				// @codingStandardsIgnoreLine
				'description' => __('Order will be marked as completed when shipment status will change to one of the listed values. By default order will not automatically change its status to completed.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns get shipment form fields
	 *
	 * @return array
	 */
	protected function getGetShipmentFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_GET_SHIPMENT_FEATURE), false)) {
			return [];
		}

		$fields = [
			'updateShipmentsSettings_title' => [
				'title' => __('Auto Tracking Settings', $this->id) . $this->proFeatureSuffix,
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure how often plugin should attempt to look for tracking updates. Plugin will use order email template with the added customer note containing current status of the shipment.', $this->id),
			],
			'updateShipmentsEnabled' => [
				'title' => __('Enable / Disable', $this->id),
				'label' => __('Enable auto tracking feature', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes
			],
			'updateShipmentsCronTaskInterval' => [
				'title' => __('Run Auto Tracking Interval (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'description' => __('How often in seconds auto tracking job should be executed.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
			'updateShipmentsFetchInterval' => [
				'title' => __('Update Shipments Interval (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'description' => __('How often in seconds tracking of shipments should be updated.', $this->id)
					. $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
			'updateShipmentsStatusChangeTimeout' => [
				'title' => __('Status Change Timeout (secs)', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Stop checking for shipment status update when it does not change within specified period.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
			'updateShipmentsMaxLimit' => [
				'title' => __('Max Shipments At Once', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'description' => __('Tracking of how many shipments we should update at once.', $this->id) . $this->proFeatureSuffix,
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns parcel adjustment form fields
	 *
	 * @return array
	 */
	protected function getParcelAdjustmentsFields(): array
	{
		$weightUnit = $this->settings['weight_unit'] ?? '';

		$fields = [
			'parcelAdjustments_title' => [
				'title' => __('Parcel Adjustments', $this->id),
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure how final weight of the parcel should be adjusted before requesting a quote.', $this->id),
			],
			'weightAdjustment' => [
				'title' => sprintf(__('Add to Weight (%s)', $this->id), $weightUnit),
				'type' => 'number',
				'custom_attributes' => ['step' => 0.01],
				'description' => __('This fixed value will be added to weight', $this->id),
				'suffix' => $weightUnit,
			],
			'weightAdjustmentPercent' => [
				'title' => __('Multiply Weight By', $this->id),
				'type' => 'number',
				'custom_attributes' => ['step' => 0.01],
				'description' => __('Weight will be multiplied by this value', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns price adjustment form fields
	 *
	 * @return array
	 */
	protected function getPriceAdjustmentsFields(): array
	{
		$fields = [
			'priceAdjustments_title' => [
				'title' => __('Shipping Rate Adjustments', $this->id),
				'type' => 'title',
				'description' => __('Configure how quoted shipping rates should be adjusted.', $this->id),
			],
			'priceAdjustment' => [
				'title' => __('Add to Rate', $this->id),
				'type' => 'number',
				'custom_attributes' => ['step' => 0.01],
				'description' => __('This value will be added to all quoted shipping rates', $this->id),
			],
			'priceAdjustmentPercent' => [
				'title' => __('Multiply Rate By', $this->id),
				'type' => 'number',
				'custom_attributes' => ['step' => 0.01],
				'description' => __('All quoted shipping rates will be multiplied by this value', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns available shipping zone fields
	 *
	 * @return array
	 */
	protected function getShippingZoneFieldsOptions(): array
	{
		$options = [
			'integration' => __('API Credentials', $this->id),
			'boxes' => __('Boxes', $this->id),
			'services' => __('Services', $this->id),
		];

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ORIGIN_FEATURE), false)) {
			$options['origin'] = __('From Address', $this->id);
		}

		$isAdvancedTabsEnabled = filter_var($this->settings['displayAdvancedSettings'] ?? 'no', FILTER_VALIDATE_BOOLEAN);

		// Return address is behind the advanced settings toggle
		if (
			$isAdvancedTabsEnabled
			&& apply_filters(HookNames::forMethod($this->id, HookNames::HAS_RETURN_ADDRESS_FEATURE), false)
			&& filter_var($this->settings['return_address']['enabled'] ?? 'no', FILTER_VALIDATE_BOOLEAN)
		) {
			$options['return_address'] = __('Return Address', $this->id);
		}

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_REQUEST_PER_CARRIER_FEATURE), false)) {
			$options['carriers'] = __('Carriers', $this->id);
		}

		if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_TARIFF_FEATURE), false)) {
			$options['tariff'] = __('Default Tariff / HS Code', $this->id);
		}

		// These options are behind the advanced tabs toggle
		if ($isAdvancedTabsEnabled) {
			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_SIGNATURE_FEATURE), false)) {
				$options['signature'] = __('Signature', $this->id);
			}

			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_INSURANCE_FEATURE), false)) {
				$options['insurance'] = __('Insurance', $this->id);
			}

			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_COD_FEATURE), false)) {
				$options['cod'] = __('Cash on Delivery', $this->id);
			}

			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ALCOHOL_FEATURE), false)) {
				$options['alcohol'] = __('Alcohol', $this->id);
			}

			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_DRY_ICE_FEATURE), false)) {
				$options['dry_ice'] = __('Dry Ice', $this->id);
			}

			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_SATURDAY_DELIVERY_FEATURE), false)) {
				$options['saturday_delivery'] = __('Saturday Delivery', $this->id);
			}

			if (apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ADDRESS_VALIDATION_FEATURE), false)) {
				$options['validate_address'] = __('Validate Address', $this->id);
			}
		}

		return $options;
	}

	/**
	 * returns live shipping rates form fields
	 *
	 * @return array
	 */
	protected function getShippingRatesFields(): array
	{
		$fields = [
			'displaySettings_title' => [
				'title' => __('Cart Rates', $this->id),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => __('Configure live shipping rate settings that will be displayed on the cart and checkout pages.', $this->id),
			],
			'enableLiveShippingRates' => [
				'title' => __('Enable / Disable', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'label' => __('Display live shipping rates on cart and checkout pages', $this->id),
				'description' => __('Please note that having it enabled can affect your API limits', $this->id),
			],
			'liveShippingRatesDisclaimer' => [
				'type' => 'title',
				'class' => 'advanced-tab-field',
				'description' => sprintf(
					'<div class="oneteamsoftware notice notice-warning inline"><p>%s<br/>%s</p></div>',
					// @codingStandardsIgnoreLine
					__('If you see shipping rates that are not what you expected, please check the size and weight of your products and boxes, as well as any changes you made in the plugin settings.', $this->id),
					__(
						'It\'s important to know that the rates you see depend on the settings you choose and not the plugin itself.',
						$this->id
					)
				),
			]
		];

		// Shipping Zones fields are always visible (no advanced-tab-field class)
		$fields += $this->getShippingZonesFields();

		// Remaining fields are hidden by default (advanced-tab-field class)
		$fields += $this->getRequiredFieldsForLiveRates();
		$fields += $this->getShippingRatesConditionsFields();
		$fields += $this->getDisplayDeliveryTimeFields();
		$fields += $this->getDisplayTrackingTypeFields();
		$fields += $this->getShipmentExtraFields();

		return $fields;
	}

	/**
	 * returns required fields for live rates
	 *
	 * @return array
	 */
	protected function getRequiredFieldsForLiveRates(): array
	{
		$fields = [
			'requiredFieldsSettings_title' => [
				'title' => __('Required Fields Settings', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Require customers to fill in specific address fields before showing live shipping rates.', $this->id),
			],
			'requireCountry' => [
				'title' => __('Require Country', $this->id),
				'label' => __('The plugin will only provide live rate quotes once the country field has been completed.', $this->id),
				// @codingStandardsIgnoreLine
				'description' => __('It may be beneficial to withhold live shipping rate quotes until the customer has chosen a country.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (!this.checked && !confirm(\'%s\n\n%s\n\n%s\')) { this.checked = true; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('Plugin will not be able to quote shipping rates without a country.', $this->id),
						__('Do you still want to disable it?', $this->id)
					)
				],
			],
			'requireCity' => [
				'title' => __('Require City', $this->id),
				'label' => __('The plugin will only provide live rate quotes once the city field has been completed.', $this->id),
				// @codingStandardsIgnoreLine
				'description' => __('It may be beneficial to withhold live shipping rate quotes until the customer has chosen a city.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (!this.checked && !confirm(\'%s\n\n%s\n\n%s\')) { this.checked = true; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('Plugin will not be able to quote shipping rates without a city.', $this->id),
						__('Do you still want to disable it?', $this->id)
					)
				],
			],
			'requirePostalCode' => [
				'title' => __('Require Postal Code', $this->id),
				'label' => __('The plugin will only provide live rate quotes once the postal code field has been completed.', $this->id),
				// @codingStandardsIgnoreLine
				'description' => __('It may be beneficial to withhold live shipping rate quotes until the customer has chosen a postal code.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (!this.checked && !confirm(\'%s\n\n%s\n\n%s\')) { this.checked = true; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('Plugin may not be able to quote shipping rates without a postal code.', $this->id),
						__('Do you still want to disable it?', $this->id)
					)
				],
			],
			'requireAddress' => [
				'title' => __('Require Street Address', $this->id),
				'label' => __(
					'The plugin will only provide live rate quotes once the street address field has been completed.',
					$this->id
				),
				// @codingStandardsIgnoreLine
				'description' => __('It may be beneficial to withhold live shipping rate quotes until the customer has chosen a street address.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
			],

		];

		return $fields;
	}

	/**
	 * returns shipping zones fields
	 *
	 * @return array
	 */
	protected function getShippingZonesFields(): array
	{
		$fields = [
			'shippingZonesSettings_title' => [
				'title' => __('Shipping Zones Settings', $this->id),
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure which settings can be overridden per shipping zone.', $this->id),
			],
			'shippingZones' => [
				'title' => __('Shipping Zones', $this->id),
				'label' => __('Control availability of this shipping method with Shipping Zones', $this->id),
				'type' => 'checkbox',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (this.checked && !confirm(\'%s\n\n%s\n\n%s\')) { this.checked = false; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('No shipping rates will be displayed until you will add plugin to desired Shipping Zones.', $this->id),
						__('Do you still want to enable it?', $this->id)
					)
				],
				'description' => sprintf(
					'<span style="color: red">%s</span>',
				// @codingStandardsIgnoreLine
				__('If this option is enabled, then live shipping rates will not be displayed until you will add plugin to the relevant shipping zones. Please note that WooCommerce does not support overlapping shipping zones.', $this->id)),
			],
			'shippingZoneFields' => [
				'title' => __('Shipping Zone Fields', $this->id) . $this->proFeatureSuffix,
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select',
				'options' => $this->getShippingZoneFieldsOptions(),
				// @codingStandardsIgnoreLine
				'description' => __('Choose what fields from the plugin settings you would like to overwrite in shipping zone settings', $this->id),
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns live shipping rates conditions fields
	 *
	 * @return array
	 */
	protected function getShippingRatesConditionsFields(): array
	{
		$fields = [
			'shippingRatesConditionsSettings_title' => [
				'title' => __('Shipping Rates Conditions Settings', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Limit the number of rates displayed and filter by minimum or maximum cost.', $this->id),
			],

			'maxShippingRates' => [
				'title' => __('Max Displayed Rates', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 1, 'min' => 1],
				'description' => __('Limit number of shipping rates displayed at once', $this->id),
			],
			'minRateCost' => [
				'title' => __('Min Shipping Rate Cost', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('Only shipping rates that are higher or equal than a given amount will be displayed', $this->id),
			],
			'maxRateCost' => [
				'title' => __('Max Shipping Rate Cost', $this->id),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('Only shipping rates that are lower or equal than a given amount will be displayed', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns display delivery time fields
	 *
	 * @return array
	 */
	protected function getDisplayDeliveryTimeFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_DISPLAY_DELIVERY_TIME_FEATURE), false)) {
			return [];
		}

		// NOT marked advanced-tab-field: this section must render by default.
		// Hiding it behind the advanced-tabs toggle left the delivery-time
		// feature undiscoverable - the very setting that switches FedEx transit
		// time requests on.
		$fields = [
			'displayDeliveryAndProcessingTimeSettings_title' => [
				'title' => __('Delivery and Processing Time Settings', $this->id),
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Display estimated delivery time and add processing time to the estimates.', $this->id),
			],
			'displayDeliveryTime' => [
				'title' => __('Display Delivery Time', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Display delivery time next to the name of a shipping method', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes
			],
			'addToDeliveryDays' => [
				'title' => __('Processing time', $this->id),
				'type' => 'number',
				'custom_attributes' => ['step' => 1, 'min' => 0],
				'suffix' => __('days', $this->id),
				// @codingStandardsIgnoreLine
				'description' => __('It will be added to the estimated delivery time', $this->id) . $this->proFeatureSuffix,
			],
		];

		return $fields;
	}

	/**
	 * returns display tracking type fields
	 *
	 * @return array
	 */
	protected function getDisplayTrackingTypeFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_DISPLAY_TRACKING_TYPE_FEATURE), false)) {
			return [];
		}

		$fields = [
			'displayTrackingType' => [
				'title' => __('Display Tracking Type', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Display type of the tracking included next to the name of a shipping method', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => $this->proFeatureAttributes
			],
		];

		return $fields;
	}

	/**
	 * returns Media Mail form fields
	 *
	 * @return array
	 */
	protected function getMediaMailFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_MEDIA_MAIL_FEATURE), false)) {
			return [];
		}

		$fields = [
			'mediaMailSettings_title' => [
				'title' => __('Media Mail Settings', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure whenever media mail shipping should be offered and under which conditions.', $this->id),
			],
			'mediaMail' => [
				'title' => __('Media Mail', $this->id),
				'type' => 'select',
				'class' => 'advanced-tab-field',
				'options' => [
					'exclude' => __('Do not offer it', $this->id),
					'only' => __('Show only Media Mail shipping method', $this->id),
					'include' => __('Show it together with other shipping methods', $this->id),
				],
			],
			'mediaMailCondition' => [
				'title' => __('Condition', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select advanced-tab-field',
				'options' => $this->taxonomies->getOptions(),
				// @codingStandardsIgnoreLine
				'description' => __('If all products in the cart or a shipping package exactly match this condition, then Medial Mail shipping will be offered. It is ignored when empty.', $this->id),
			],
		];

		return $fields;
	}

	/**
	 * returns the AI Gateway promotional fields
	 *
	 * The first slide of the promo slideshow. The plugin already registers the
	 * abilities an assistant needs (settings, zones, services, rates, shipments,
	 * labels, tracking), so the pitch is not aspirational: with AI Gateway
	 * active and the shipping scopes granted, an assistant really can configure
	 * this plugin and buy and track labels.
	 *
	 * @return array
	 */
	protected function getAiGatewayFields(): array
	{
		// is_plugin_active() lives in wp-admin; getFields() is also called from
		// the API-credentials validator, which can run outside the admin (a REST
		// call, a cron). Guard it, or the form fatals where the banner is not
		// even rendered.
		$isActive = function_exists('is_plugin_active')
			&& (is_plugin_active('ai-gateway/ai-gateway.php')
				|| is_plugin_active('ai-gateway-pro/ai-gateway-pro.php'));

		if ($isActive) {
			$title = __('Your AI assistant can run this plugin.', $this->id);
			$linkText = __('Manage AI Gateway', $this->id);
			$link = admin_url('admin.php?page=ai-gateway');
			$body = __(
				'AI Gateway is active. Grant it the shipping scopes and your assistant can read and change '
					. 'these settings, print labels, buy postage and track shipments - all through AI.',
				$this->id
			);
		} else {
			$title = __('Let AI configure and run your shipping - for free.', $this->id);
			$linkText = __('AI Gateway', $this->id);
			$link = 'https://1teamsoftware.com/product/ai-gateway/';
			$body = __(
				'Install our free AI Gateway and let ChatGPT, Codex, Claude, Cursor, Antigravity or any other agent set this plugin up for you, '
					. 'print labels, buy postage and track shipments - all through AI.',
				$this->id
			);
		}

		return [
			'ai_gateway_promo' => [
				'type' => 'title',
				// notice-warning, not notice-info: this is the one slide that
				// should be noticed, and the yellow is WordPress core's own
				// warning notice, so it needs no new CSS.
				'description' => sprintf(
					// @codingStandardsIgnoreLine
					'<div class="oneteamsoftware notice notice-warning inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
					$title,
					$link,
					$linkText,
					$body
				),
			],
		];
	}

	/**
	 * returns the license form fields
	 *
	 * @return array
	 */
	protected function getLicenseFields(): array
	{
		$fields = apply_filters(HookNames::forMethod($this->id, HookNames::GET_LICENSE_FORM_FIELDS), []);
		if (empty($fields)) {
			return [];
		}

		$isActive = empty($this->proFeatureAttributes);

		$fields = [
			'license_title' => [
				'title' => __('License', $this->id),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => $isActive
					? __('Your PRO license is active. Manage your license key below.', $this->id)
					: __('Enter your license key to activate PRO features and receive updates.', $this->id),
			],
			'license_status' => [
				'type' => 'title',
				'description' => $this->renderLicenseStatusCard(),
			],
		] + $fields;

		// Enrich license key field description with account dashboard link
		if (isset($fields['licenseKey'])) {
			$fields['licenseKey']['description'] = sprintf(
				// @codingStandardsIgnoreLine
				__('A valid license key is required for plugin to work. You can find your license key in your purchase confirmation email or your %s.', $this->id),
				sprintf(
					'<a href="%s" target="_blank">%s</a>',
					'https://1teamsoftware.com/my-account/view-license-keys/',
					__('account dashboard', $this->id)
				)
			);
		}

		return $fields;
	}

	/**
	 * Renders a license status card using ots-notice styles
	 *
	 * Uses proFeatureAttributes to detect license status:
	 * empty = license active, non-empty = license inactive.
	 *
	 * @return string
	 */
	protected function renderLicenseStatusCard(): string
	{
		$isActive = empty($this->proFeatureAttributes);
		// @codingStandardsIgnoreLine
		$proUrl = 'https://1teamsoftware.com/product/' . preg_replace('/wc/', 'woocommerce', $this->id) . '-pro/';

		if ($isActive) {
			return sprintf(
				'<div class="ots-notice ots-notice--success">'
				. '<div class="ots-notice-header">'
				. '<span class="dashicons dashicons-yes-alt ots-notice-icon"></span>'
				. '<div class="ots-notice-content">'
				. '<span class="ots-notice-title">%s</span>'
				. '</div>'
				. '<span class="ots-notice-status">%s</span>'
				. '</div>'
				. '</div>',
				esc_html__('PRO VERSION ACTIVE', $this->id),
				esc_html__('Valid', $this->id)
			);
		}

		return sprintf(
			'<div class="ots-notice">'
			. '<div class="ots-notice-header">'
			. '<span class="dashicons dashicons-star-filled ots-notice-icon"></span>'
			. '<div class="ots-notice-content">'
			. '<span class="ots-notice-title">%s</span>'
			. '<p class="ots-notice-desc">%s</p>'
			. '</div>'
			. '<a href="%s" target="_blank" class="button button-primary">%s</a>'
			. '</div>'
			. '</div>',
			esc_html__('PRO FEATURES INACTIVE', $this->id),
			// @codingStandardsIgnoreLine
			esc_html__('Enter your license key below to activate PRO features and receive updates.', $this->id),
			esc_url($proUrl),
			esc_html__('Get PRO Version', $this->id)
		);
	}

	/**
	 * returns store form fields
	 *
	 * @return array
	 */
	protected function getStoreFields(): array
	{
		$stores = apply_filters(HookNames::forMethod($this->id, HookNames::GET_STORES), []);
		if (empty($stores)) {
			return [];
		}

		$fields = [
			'store' => [
				'title' => __('Store', $this->id),
				'type' => 'select',
				// use array_replace_recursive because array_merge will reunumerate numeric keys
				'options' => array_replace_recursive(['' => __('Choose a store', $this->id)], $stores),
			],
		];

		return $fields;
	}

	/**
	 * returns warehouse form fields
	 *
	 * @return array
	 */
	protected function getWarehouseFields(): array
	{
		$warehouses = apply_filters(HookNames::forMethod($this->id, HookNames::GET_WAREHOUSES), []);
		if (empty($warehouses)) {
			return [];
		}

		$fields = [
			'warehouse' => [
				'title' => __('Warehouse', $this->id),
				'type' => 'select',
				// use array_replace_recursive because array_merge will reunumerate numeric keys
				'options' => array_replace_recursive(['' => __('Choose a warehouse', $this->id)], $warehouses),
			],
		];

		return $fields;
	}

	/**
	 * returns WCFM PROMO form fields
	 *
	 * @return array
	 */
	protected function getWcfmPromoFields(): array
	{
		if (false === is_plugin_active('wc-multivendor-marketplace/wc-multivendor-marketplace.php')) {
			return [];
		}

		if (is_plugin_active('wc-shipping-labels-for-wcfm-pro/wc-shipping-labels-for-wcfm-pro.php')) {
			return [];
		}

		$fields = [
			'shipping_labels_for_wcfm_pro_link' => [
				'type' => 'title',
				'description' => sprintf(
					// @codingStandardsIgnoreLine
					'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
					__('Do you want Vendors to be able to Print Shipping Labels?', $this->id),
					'https://1teamsoftware.com/product/woocommerce-shipping-labels-for-wcfm-pro/',
					__('Shipping Labels for WCFM PRO', $this->id),
					// @codingStandardsIgnoreLine
					__('plugin is required, to add an ability to Vendors to print Shipping Labels in WCFM Frontend.', $this->id)
				),
			],
		];

		return $fields;
	}

	/**
	 * returns Dokan PROMO form fields
	 *
	 * @return array
	 */
	protected function getDokanPromoFields(): array
	{
		if (false === function_exists('dokan_get_store_info')) {
			return [];
		}

		if (is_plugin_active('wc-shipping-labels-for-dokan-pro/wc-shipping-labels-for-dokan-pro.php')) {
			return [];
		}

		$fields = [
			'shipping_labels_for_dokan_pro_link' => [
				'type' => 'title',
				'description' => sprintf(
					// @codingStandardsIgnoreLine
					'<div class="oneteamsoftware notice notice-info inline promo"><p><strong>%s</strong><br/><strong><a href="%s" target="_blank">%s</a></strong> %s</p></div>',
					__('Do you want Vendors to be able to Print Shipping Labels?', $this->id),
					'https://1teamsoftware.com/product/woocommerce-shipping-labels-for-dokan-pro/',
					__('Shipping Labels for Dokan PRO', $this->id),
					// @codingStandardsIgnoreLine
					__('plugin is required, to add an ability to Vendors to print Shipping Labels in Dokan Dashboard.', $this->id)
				),
			],
		];

		return $fields;
	}

	/**
	 * returns array of available order statuses
	 *
	 * @return array
	 */
	protected function getOrderStatuses(): array
	{
		$statuses = wc_get_order_statuses();
		if (empty($statuses)) {
			$statuses = [];
		}

		if (function_exists('wc_order_status_manager')) {
			$query = new WP_Query([
				'post_type' => 'wc_order_status',
				'post_status' => 'publish',
				'posts_per_page' => -1,
				'suppress_filters' => 1,
				'orderby' => 'menu_order',
				'order' => 'ASC',
			]);

			foreach ($query->posts as $status) {
				$statuses['wc-' . $status->post_name] = $status->post_title;
			}

			wp_reset_postdata();
		}

		return $statuses;
	}

	/**
	 * returns address fields
	 *
	 * @param string $key
	 * @param string|null $country
	 * @return array
	 */
	private function getAddressFields(string $key, ?string $country): array
	{
		$states = $this->countriesProxy->get_states($country ?? ($this->settings[$key]['country'] ?? 'US'));

		$fields = [
			$key . '[name]' => [
				'title' => __('Name', $this->id),
				'type' => 'text',
			],
			$key . '[company]' => [
				'title' => __('Company', $this->id),
				'type' => 'text',
			],
			$key . '[email]' => [
				'title' => __('Email', $this->id),
				'type' => 'email',
			],
			$key . '[phone]' => [
				'title' => __('Phone', $this->id),
				'type' => 'text',
			],
			$key . '[country]' => [
				'title' => __('Country', $this->id),
				'type' => 'select',
				'options' => $this->countriesProxy->get_countries(),
				'custom_attributes' => [
					'data-country-state-handler' => 'true',
					'class' => 'wc-shippo-country-select'
				],
			],
			$key . '[state]' => [
				'title' => __('State', $this->id),
				'type' => empty($states) ? 'text' : 'select',
				'options' => $states,
			],
			$key . '[city]' => [
				'title' => __('City', $this->id),
				'type' => 'text',
			],
			$key . '[postcode]' => [
				'title' => __('Zip / Postal Code', $this->id),
				'type' => 'text',
			],
			$key . '[address]' => [
				'title' => __('Address 1', $this->id),
				'type' => 'text',
			],
			$key . '[address_2]' => [
				'title' => __('Address 2', $this->id),
				'type' => 'text',
			],
		];

		return $fields;
	}

	/**
	 * returns default tariff field when the tariff feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function getDefaultTariffFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_TARIFF_FEATURE), false)) {
			return [];
		}

		return [
			'defaultTariff' => [
				'title' => __('Default Tariff #', $this->id),
				'type' => 'text',
				'description' => sprintf(
					// @codingStandardsIgnoreLine
					__('%sTariff number%s is required by some carriers for international shipments. It will be used to get shipping quotes unless overwritten during shipping label creation.', $this->id),
					'<a href="https://hts.usitc.gov/" target="_blank">',
					'</a>'
				),
			],
		];
	}

	/**
	 * returns default services section fields (title, country of origin, domestic and international service)
	 *
	 * @return array
	 */
	private function getDefaultServicesFields(): array
	{
		$services = apply_filters(HookNames::forMethod($this->id, HookNames::GET_SERVICES), []);

		return [
			'defaultServicesSettings_title' => [
				'title' => __('Default Services', $this->id),
				'type' => 'title',
				// @codingStandardsIgnoreLine
				'description' => __('Configure default shipping services and country of origin for shipments.', $this->id),
			],
			'defaultCountryOfOrigin' => [
				'title' => __('Country of Origin', $this->id),
				'type' => 'select',
				'options' => $this->countriesProxy->get_countries(),
			],
			'defaultDomesticService' => [
				'title' => __('Domestic Service', $this->id) . $this->proFeatureSuffix,
				'description' => __('By default use this service for Domestic Shipments', $this->id),
				'type' => 'select',
				'options' => array_replace_recursive(['' => __('No default service', $this->id)], $services),
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
			'defaultInternationalService' => [
				'title' => __('International Service', $this->id) . $this->proFeatureSuffix,
				'description' => __('By default use this service for International Shipments', $this->id),
				'type' => 'select',
				'options' => array_replace_recursive(['' => __('No default service', $this->id)], $services),
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];
	}

	/**
	 * returns return service fields when the origin feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function getReturnServicesFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ORIGIN_FEATURE), false)) {
			return [];
		}

		$services = apply_filters(HookNames::forMethod($this->id, HookNames::GET_SERVICES), []);

		return [
			'defaultDomesticReturnService' => [
				'title' => __('Domestic Return Service', $this->id) . $this->proFeatureSuffix,
				'description' => __('By default use this service for Domestic Return Shipments', $this->id),
				'type' => 'select',
				'options' => array_replace_recursive(['' => __('No default service', $this->id)], $services),
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
			'defaultInternationalReturnService' => [
				'title' => __('International Return Service', $this->id) . $this->proFeatureSuffix,
				'description' => __('By default use this service for International Return Shipments', $this->id),
				'type' => 'select',
				'options' => array_replace_recursive(['' => __('No default service', $this->id)], $services),
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];
	}

	/**
	 * returns address validation fields when the address validation feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function getAddressValidationFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_ADDRESS_VALIDATION_FEATURE), false)) {
			return [];
		}

		return [
			'addressValidationSettings_title' => [
				'title' => __('Address Validation', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure address validation settings.', $this->id),
			],
			'validateAddress' => [
				'title' => __('Validate Address', $this->id),
				// phpcs:ignore
				'label' => __('Require shipping address validation before accepting an order (additional fees may apply). Note: 1TeamSoftware is not responsible for any fees incurred.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (this.checked && !confirm(\'%s\n\n%s\n\n%s\n\n%s\')) { this.checked = false; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('You might be charged by a shipping provider for each address validation.', $this->id),
						// @codingStandardsIgnoreLine
						__('In cases when you do not have billing properly setup, live shipping rates might not be returned.', $this->id),
						__('Do you still want to enable it?', $this->id)
					),
				],
			],
		];
	}

	/**
	 * returns combine-boxes and use-cube-dimensions fields when pro feature attributes are present, or an empty array
	 *
	 * @return array
	 */
	private function getProductCombineFields(): array
	{
		if (false === empty($this->proFeatureAttributes)) {
			return [
				'combineBoxes' => [
					'title' => __('Combine All Products', $this->id),
					// @codingStandardsIgnoreLine
					'label' => __('Combine all the products and ship together. Product dimensions and weight will be summed and shipping rate will be quoted only once.', $this->id),
					'type' => 'checkbox',
					'class' => 'advanced-tab-field',
					'custom_attributes' => [
						// @codingStandardsIgnoreLine
						'onchange' => 'if (false === this.checked) { jQuery("[id*=useCubeDimensions]").prop("checked", false); }',
					],
				],
				'useCubeDimensions' => [
					'title' => __('Use Cube Dimensions', $this->id),
					// @codingStandardsIgnoreLine
					'label' => __('Parcel dimensions will be converted into cube with equally long sides. It can only be used when Combine All Products is enabled.', $this->id),
					'type' => 'checkbox',
					'custom_attributes' => [
						'onchange' => sprintf(
							// @codingStandardsIgnoreLine
							'if (this.checked && !jQuery("[id*=combineBoxes]").prop("checked")) { this.checked = false; alert("%s\n\n%s"); }',
							__('WARNING!!!', $this->id),
							// @codingStandardsIgnoreLine
							__('Combine All Products must be enabled before Use Cube Dimensions can be used.', $this->id)
						)
					],
					'class' => 'advanced-tab-field',
				],
			];
		}

		return [];
	}

	/**
	 * returns insurance settings section fields (title + checkbox) when the insurance feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function buildInsuranceSettingsFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_INSURANCE_FEATURE), false)) {
			return [];
		}

		return [
			'insuranceSettings_title' => [
				'title' => __('Insurance', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure shipment insurance settings.', $this->id),
			],
			'insurance' => [
				'title' => __('Include Insurance', $this->id),
				'label' => __('Add insurance fee to the shipping rate', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
			],
		];
	}

	/**
	 * returns Saturday delivery settings section fields (title + checkbox) when the Saturday delivery feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function buildSaturdayDeliverySettingsFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_SATURDAY_DELIVERY_FEATURE), false)) {
			return [];
		}

		return [
			'saturdayDeliverySettings_title' => [
				'title' => __('Saturday Delivery', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure Saturday delivery options.', $this->id),
			],
			'saturday_delivery' => [
				'title' => __('Saturday Delivery', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Display only shipping rates that are eligible for Saturday delivery', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];
	}

	/**
	 * returns hold-for-pickup section fields when the hold-for-pickup feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function getHoldForPickupFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_HOLD_FOR_PICKUP_FEATURE), false)) {
			return [];
		}

		return [
			'holdForPickupSettings_title' => [
				'title' => __('Hold For Pickup', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure hold for pickup options.', $this->id),
			],
			'hold_for_pickup' => [
				'title' => __('Hold For Pickup', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Package will wait at carrier facility for pickup', $this->id) . $this->proFeatureSuffix,
				'type' => 'checkbox',
				'custom_attributes' => $this->proFeatureAttributes,
				'class' => 'advanced-tab-field',
			],
		];
	}

	/**
	 * returns COD section title field when the COD feature is enabled, or an empty array
	 *
	 * @return array
	 */
	private function getCodTitleFields(): array
	{
		if (!apply_filters(HookNames::forMethod($this->id, HookNames::HAS_COD_FEATURE), false)) {
			return [];
		}

		return [
			'codSettings_title' => [
				'title' => __('Cash on Delivery', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Configure cash on delivery payment collection settings.', $this->id),
			],
		];
	}

	/**
	 * returns default dimensions and weight section fields, computing unit labels from settings
	 *
	 * @return array
	 */
	private function getDefaultDimensionWeightFields(): array
	{
		$dimensionUnit = $this->settings['dimension_unit'] ?? '';
		$weightUnit = $this->settings['weight_unit'] ?? '';

		return [
			'defaultDimensionsSettings_title' => [
				'title' => __('Default Dimensions & Weight', $this->id),
				'type' => 'title',
				'class' => 'advanced-tab-field',
				// @codingStandardsIgnoreLine
				'description' => __('Fallback values used when products are missing dimension or weight data.', $this->id),
			],
			'requireCompanyName' => [
				'title' => __('Require Company Name', $this->id),
				'label' => __('Plugin will not allow to checkout unless company name is filled', $this->id),
				// @codingStandardsIgnoreLine
				'description' => __('It can be useful when your carrier requires that recipient will have a company name before it will return any shipping rates.', $this->id),
				'type' => 'checkbox',
				'class' => 'advanced-tab-field',
			],
			'defaultLength' => [
				'title' => sprintf(__('Default Length (%s)', $this->id), $dimensionUnit),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('This value will be used when package does not have length information', $this->id),
				'suffix' => $dimensionUnit,
			],
			'defaultWidth' => [
				'title' => sprintf(__('Default Width (%s)', $this->id), $dimensionUnit),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('This value will be used when package does not have width information', $this->id),
				'suffix' => $dimensionUnit,
			],
			'defaultHeight' => [
				'title' => sprintf(__('Default Height (%s)', $this->id), $dimensionUnit),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('This value will be used when package does not have height information', $this->id),
				'suffix' => $dimensionUnit,
			],
			'defaultWeight' => [
				'title' => sprintf(__('Default Weight (%s)', $this->id), $weightUnit),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('This value will be used when package does not have weight information', $this->id),
				'suffix' => $weightUnit,
			],
			'minWeight' => [
				'title' => sprintf(__('Min Weight (%s)', $this->id), $weightUnit),
				'type' => 'number',
				'class' => 'advanced-tab-field',
				'custom_attributes' => ['step' => 0.01, 'min' => 0],
				// @codingStandardsIgnoreLine
				'description' => __('Minimum package weight enforced when calculated weight is lower. Important for carriers that require a minimum weight threshold.', $this->id),
				'suffix' => $weightUnit,
			],
		];
	}
}
