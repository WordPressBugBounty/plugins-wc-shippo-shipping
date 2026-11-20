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

namespace OneTeamSoftware\WC\Shipping\Hooks;

use OneTeamSoftware\WC\Shipping\AbstractShippingMethod;
use OneTeamSoftware\WC\Shipping\Helper\SettingsPageHelper;
use OneTeamSoftware\WC\Shipping\Hooks\SettingsForm\LoadingOverlayManager;
use OneTeamSoftware\WC\Shipping\SetupValidation\ValidationItemsBase;
use OneTeamSoftware\WC\Shipping\SetupValidation\ValidationResultsAggregator;
use OneTeamSoftware\WP\AccordionFormEnhancer\AccordionFormEnhancerAssetHelper;
use OneTeamSoftware\WP\FormSaveValidator\FormSaveValidatorAssetHelper;
use OneTeamSoftware\WP\FormSectionValidator\FormSectionValidatorAjax;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use OneTeamSoftware\WP\PromoSlideshow\PromoSlideshow;
use OneTeamSoftware\WP\SensitiveFields\SensitiveFields;

class SettingsForm extends AbstractShippingMethod
{
	protected string $pluginPath;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param string $pluginPath Path to the main plugin file (for asset URL resolution)
	 */
	public function __construct(string $id, string $pluginPath = '')
	{
		parent::__construct();

		$this->id = $id;
		$this->pluginPath = $pluginPath;
	}

	/**
	 * registers hooks required for settings form to work
	 *
	 * @return void
	 */
	public function register(): void
	{
		add_filter(HookNames::forMethod($this->id, HookNames::GET_BOXES_FORM_FIELDS), [$this, 'getBoxesFormFields'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_CARRIERS_FORM_FIELDS), [$this, 'getCarriersFormFields'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_SERVICES_FORM_FIELDS), [$this, 'getServicesFormFields'], 1, 0);

		add_filter('validate_' . HookNames::forMethod($this->id, HookNames::BOXES_FIELD), [$this, 'validateBoxes'], 10, 2);
		add_filter('generate_' . HookNames::forMethod($this->id, HookNames::BOXES_HTML), [$this, 'getBoxesHtml'], 10, 3);

		add_filter('validate_' . HookNames::forMethod($this->id, HookNames::SERVICES_FIELD), [$this, 'validateServices'], 10, 2);
		add_filter('generate_' . HookNames::forMethod($this->id, HookNames::SERVICES_HTML), [$this, 'getServicesHtml'], 10, 3);

		// Enqueue accordion form enhancer assets (CSS/JS) - needed for both base and PRO versions
		add_action('admin_enqueue_scripts', [$this, 'enqueueAccordionAssets'], 10, 0);
	}

	/**
	 * Hooks don't store anything, so it should return null
	 *
	 * @param string $key
	 * @param mixed $defaultValue
	 * @return null
	 */
	// @codingStandardsIgnoreLine
	public function get_option($key, $defaultValue = null)
	{
		return null;
	}

	/**
	 * returns boxes form fields
	 *
	 * @return array
	 */
	public function getBoxesFormFields(): array
	{
		$formFields = [
			'boxes_title' => [
				'title' => __('Boxes', $this->id) . $this->getProFeatureSuffix(),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => __('Configure shipping boxes you use, so we can automatically determine how items will be packed and get more accurate shipping rates quote.', $this->id),
			],
			'combineBoxes' => [
				'title' => __('Combine All Boxes', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Try to find a bigger box to ship everything as one package, instead of requesting shipping quote for each of the boxes and then asking customer to pay a sum of all the fees.', $this->id),
				'type' => 'checkbox',
				'default' => 'yes',
				'custom_attributes' => array_merge([
					'onchange' => 'if (!this.checked) { jQuery("[id*=useCubeDimensions]").prop("checked", false); }',
				], $this->getProFeatureAttributes()),
			],
			'useCubeDimensions' => [
				'title' => __('Use Cube Dimensions', $this->id),
				// @codingStandardsIgnoreLine
				'label' => __('Parcel dimensions will be converted into cube with equally long sides. It can only be used when Combine All Boxes is enabled.', $this->id),
				'type' => 'checkbox',
				'custom_attributes' => array_merge([
					'onchange' => sprintf(
						// @codingStandardsIgnoreLine
						'if (this.checked && !jQuery("[id*=combineBoxes]").prop("checked")) { this.checked = false; alert("%s\n\n%s"); }',
						__('WARNING!!!', $this->id),
						__('Combine All Products must be enabled before Use Cube Dimensions can be used.', $this->id)
					)
				], $this->getProFeatureAttributes()),
				'class' => 'advanced-tab-field',
			],
			'boxes' => [
				'type' => 'boxes',
				'custom_attributes' => $this->getProFeatureAttributes(),
			],
		];

		return $formFields;
	}

	/**
	 * returns carriers form fields
	 *
	 * @return array
	 */
	public function getCarriersFormFields(): array
	{
		if (false === apply_filters(HookNames::forMethod($this->id, HookNames::HAS_REQUEST_PER_CARRIER_FEATURE), false)) {
			return [];
		}

		$carriers = apply_filters(HookNames::forMethod($this->id, HookNames::GET_CARRIERS), []);

		$fields = [
			'carriers_title' => [
				'title' => __('Carriers', $this->id) . $this->getProFeatureSuffix(),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => __('Choose which carriers will be queried.', $this->id),
			],
			'carriers' => [
				'title' => __('Carriers', $this->id),
				'type' => 'multiselect',
				'class' => 'wc-enhanced-select',
				'options' => $carriers,
				// @codingStandardsIgnoreLine
				'description' => __('If any carrier is chosen then plugin will query only selected carriers, otherwise all carriers will be queried.', $this->id),
				'custom_attributes' => $this->getProFeatureAttributes(),
			],
		];

		return $fields;
	}

	/**
	 * returns services form fields
	 *
	 * @return array
	 */
	public function getServicesFormFields(): array
	{
		$formFields = [
			'services_title' => [
				'title' => __('Services', $this->id) . $this->getProFeatureSuffix(),
				'type' => 'title',
				'class' => 'tab',
				// @codingStandardsIgnoreLine
				'description' => __('Control visibility of the services returned by the API, customize the shipping methods\' name that customers will see as well as define shipping rate adjustments.', $this->id),
			],
			'enableServices' => [
				'title' => __('Enable / Disable Services', $this->id),
				'label' => __('Display all available services', $this->id),
				'type' => 'checkbox',
				'default' => 'yes',
				'custom_attributes' => [
					'onchange' => sprintf(
						'if (!this.checked && !confirm(\'%s\n\n%s\n\n%s\n\n%s\')) { this.checked = true; }',
						__('WARNING!!!', $this->id),
						// @codingStandardsIgnoreLine
						__('Unchecking this option can cause disappearance of all the shipping rates.', $this->id),
						// @codingStandardsIgnoreLine
						__('Please verify that services you have added below are displayed with this option enabled.', $this->id),
						__('Do you still want to disable it?', $this->id)
					),
				] + $this->getProFeatureAttributes()
			],
			'services' => [
				'type' => 'services',
				'custom_attributes' => $this->getProFeatureAttributes()
			],
		];

		return $formFields;
	}

	/**
	 * validates posted boxes
	 *
	 * @param array $postedBoxes
	 * @param string $key
	 * @return array
	 */
	public function validateBoxes(array $postedBoxes, string $key): array
	{
		// Implemented in PRO version
		return [];
	}

	/**
	 * returns boxes html displayed in the settings
	 *
	 * @param string $html
	 * @param string $key
	 * @param array $field
	 * @return string
	 */
	public function getBoxesHtml(string $html = '', string $key = '', array $field = []): string
	{
		// Implemented in PRO version

		ob_start();
		?>
		<tr valign="top" id="<?php echo esc_attr($this->id) ?>_boxes">
			<td class="forminpxx" colspan="2">
				<table class="widefat wc-shipping-classes">
					<thead>
						<tr>
							<td colspan="10">
								<?php
								// @codingStandardsIgnoreLine
								_e('PRO version allows to specify max weight that boxes can carry, outer dimensions, weight and inner padding of the boxes that are used to ship items', $this->id);
								?>
							</td>
						</tr>
						<tr>
							<th>&nbsp;</th>
							<th width="1%"><?php echo esc_html__('Enabled', $this->id); ?></th>
							<th><?php echo esc_html__('Name', $this->id); ?> (*)</th>
							<th><?php echo esc_html__('Type', $this->id); ?> (*)</th>
							<th><?php echo esc_html__('Length', $this->id); ?> (*)</th>
							<th><?php echo esc_html__('Width', $this->id); ?> (*)</th>
							<th><?php echo esc_html__('Height', $this->id); ?> (*)</th>
							<th><?php echo esc_html__('Weight', $this->id); ?> (*)</th>
							<th><?php echo esc_html__('Box Inner Padding', $this->id); ?></th>
							<th><?php echo esc_html__('Max Contents Weight', $this->id); ?></th>
						</tr>
					</thead>
					<tfoot>
						<tr>
							<th colspan="10">
								<a href="#" class="button plus insert">
									<?php echo esc_html__('Add Box', $this->id); ?>
								</a>
								<a href="#" class="button minus remove">
									<?php echo esc_html__('Remove selected box(es)', $this->id); ?>
								</a>
							</th>
						</tr>
						<tr>
							<td colspan="10"><?php echo esc_html__('Fields marked with (*) are required', $this->id); ?></td>
						</tr>
					</tfoot>
					<tbody>
						<tr>
							<td width="1%" class="my-check-column"><input type="checkbox" disabled></td>
							<td width="1%"><input type="checkbox" checked="checked" disabled></td>
							<td><input type="text" value="12x9x2" size="50" disabled></td>
							<td>
								<select disabled>
									<option value="parcel" selected="selected">Parcel</option>
								</select>
							</td>
							<td><input type="number" step="0.01" style="width: 80px" value="600" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="304.8" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="228.6" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="58" disabled> g</td>
							<td><input type="number" step="0.01" style="width: 80px" value="3" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="186" disabled> g</td>
						</tr>
						<tr>
							<td width="1%" class="my-check-column"><input type="checkbox" disabled></td>
							<td width="1%"><input type="checkbox" checked="checked" disabled></td>
							<td><input type="text" value="8x6x4" size="50" disabled></td>
							<td>
								<select disabled>
									<option value="parcel" selected="selected">Parcel</option>
								</select>
							</td>
							<td><input type="number" step="0.01" style="width: 80px" value="400" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="203.2" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="152.4" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="101.6" disabled> g</td>
							<td><input type="number" step="0.01" style="width: 80px" value="2" disabled> mm</td>
							<td><input type="number" step="0.01" style="width: 80px" value="130" disabled> g</td>
						</tr>
					</tbody>
				</table>
			</td>
		</tr>
		<?php
		return ob_get_clean();
	}

	/**
	 * validates posted services
	 *
	 * @param array $postedServices
	 * @param string $key
	 * @return array
	 */
	public function validateServices(array $postedServices, string $key): array
	{
		// Implemented in PRO version
		return [];
	}

	/**
	 * returns services html displayed in the settings
	 *
	 * @param string $html
	 * @param string $key
	 * @param array $field
	 * @return string
	 */
	public function getServicesHtml(string $html = '', string $key = '', array $field = []): string
	{
		// Implemented in PRO version

		ob_start();
		?>
		<tr valign="top" id="<?php echo esc_attr($this->id) ?>_services">
			<td class="forminp" colspan="2">
				<table class="widefat wc-shipping-classes">
					<thead>
						<tr>
							<td colspan="6">
								<?php
								// @codingStandardsIgnoreLine
								_e('PRO version allows to specify shipping method services that you want to display / customize.', $this->id); 
								?>
							</td>
						</tr>
						<tr>
							<th width="1%">&nbsp;</th>
							<th width="1%"><?php echo esc_html__('Enabled', $this->id); ?></th>
							<th><?php echo esc_html__('Name', $this->id); ?></th>
							<th><?php echo esc_html__('Name Displayed to Customers', $this->id); ?></th>
							<th><?php echo esc_html__('Add to Rate', $this->id); ?></th>
							<th><?php echo esc_html__('Multiply Rate By', $this->id); ?></th>
						</tr>
					</thead>
					<tfoot>
						<tr>
							<th colspan="10">
								<a href="#" class="button plus insert">
									<?php echo esc_html__('Add Service', $this->id); ?>
								</a>
								<a href="#" class="button minus remove">
									<?php echo esc_html__('Remove Selected Services', $this->id); ?>
								</a>
							</th>
						</tr>
						<tr>
							<td colspan="9">
								<p><em>* <?php
									// @codingStandardsIgnoreLine
									_e('Shipping rate adjustments will be applied to the base rate returned by the service and they will overwrite global rate adjustments.', $this->id); 
								?></em></p>
							</td>
						</tr>
					</tfoot>
					<tbody>
						<tr>
							<td width="1%" class="my-check-column"><input type="checkbox" disabled></td>
							<td width="1%"><input type="checkbox" checked="checked" disabled></td>
							<td><strong>Canada Post Xpresspost</strong></td>
							<td><input type="text" value="Express Post" size="50" disabled></td>
							<td><input type="number" step="0.01" style="width: 80px" value="0.5" disabled></td>
							<td><input type="number" step="0.01" style="width: 80px" value="" disabled></td>
						</tr>
						<tr>
							<td width="1%" class="my-check-column"><input type="checkbox" disabled></td>
							<td width="1%"><input type="checkbox" checked="checked" disabled></td>
							<td><strong>USPS First Class</strong></td>
							<td><input type="text" value="My First Class" size="50" disabled></td>
							<td><input type="number" step="0.01" style="width: 80px" value="" disabled></td>
							<td><input type="number" step="0.01" style="width: 80px" value="1.15" disabled></td>
						</tr>
					</tbody>
				</table>
			</td>
		</tr>
		<?php
		return ob_get_clean();
	}

	/**
	 * Enqueue accordion form enhancer and form save validator assets
	 *
	 * @return void
	 */
	public function enqueueAccordionAssets(): void
	{
		// Only load on WooCommerce settings page for this shipping method
		$screen = get_current_screen();
		if (!$screen || $screen->id !== 'woocommerce_page_wc-settings') {
			return;
		}

		// Check if we're on the shipping method settings tab
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		if (!isset($_GET['tab']) || sanitize_text_field(wp_unslash($_GET['tab'])) !== 'shipping') {
			return;
		}

		// Check if this is our shipping method's settings page (section) or matching instance settings.
		// Use exact match: a prefix match would make plugin A claim plugin B's page when A's id
		// is a prefix of B's id (e.g. "wc_shipstation_shipping" vs "wc_shipstation_shipping_v2"),
		// causing assets like the accordion enhancer to be enqueued twice on B's page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		$section = isset($_GET['section']) ? sanitize_text_field(wp_unslash($_GET['section'])) : '';
		$isSection = ($section === $this->id);
		$isInstance = SettingsPageHelper::isMatchingInstancePage($this->id);
		if (!$isSection && !$isInstance) {
			return;
		}

		$version = apply_filters(HookNames::forMethod($this->id, HookNames::ASSETS_VERSION), '1.0.0');

		// Initialize and register the loading overlay with shipping-specific messages
		$assetsUrl = plugin_dir_url($this->pluginPath) . 'assets/';
		$loadingOverlayManager = new LoadingOverlayManager($assetsUrl, $version);
		$loadingOverlayManager->register($this->id, [
			'messages' => [
				__('Validating configuration...', 'flavor'),
				__('Checking API credentials...', 'flavor'),
				__('Verifying shipping settings...', 'flavor'),
				__('Testing carrier connection...', 'flavor'),
				__('Almost there...', 'flavor'),
				__('Working hard...', 'flavor'),
				__('Sit tight...', 'flavor'),
				__('Just a moment...', 'flavor'),
			],
			'submessage' => __('This may take a moment...', 'flavor'),
			'rotationInterval' => 2500,
		]);
		$loadingOverlayManager->boot();

		// Register and enqueue accordion form enhancer (sections config only)
		$accordionHelper = new AccordionFormEnhancerAssetHelper($this->pluginPath, $this->id, $version);
		$accordionHelper->register();
		$results = $this->getValidationResults();

		$accordionHelper->enqueue([
			'formSelector' => '#mainform',
			'pluginId' => $this->id,
			'cssPrefix' => 'afe',
			'sections' => $this->buildAccordionSectionsConfig($results),
		]);

		// Reset to Defaults button — hidden behind Advanced Settings toggle via CSS
		$resetHandle = $this->id . '-reset-defaults';
		wp_enqueue_script(
			$resetHandle,
			plugin_dir_url($this->pluginPath) . 'assets/js/ResetToDefaults.js',
			[],
			$version,
			true
		);
		wp_localize_script($resetHandle, 'resetToDefaultsConfig', [
			'ajaxUrl' => admin_url('admin-ajax.php'),
			'action' => HookNames::forMethod($this->id, HookNames::RESET_TO_DEFAULTS),
			'nonce' => wp_create_nonce(HookNames::forMethod($this->id, HookNames::RESET_TO_DEFAULTS)),
			'buttonLabel' => __('Reset to Defaults', $this->id),
			'buttonLabelResetting' => __('Resetting...', $this->id),
			'buttonClass' => 'advanced-tab-field',
			'confirmMessage' => __(
				'This will reset all settings to their defaults, remove the shipping method from all zones, '
				. 'and clear validation results. Your license key and API credentials will be preserved. '
				. 'This action cannot be undone. Are you sure?',
				$this->id
			),
			'errorMessage' => __('Reset failed', $this->id),
		]);

		// Register and enqueue form save validator (nonce config only)
		$validatorHelper = new FormSaveValidatorAssetHelper($this->pluginPath, $this->id, $version);
		$validatorHelper->register();

		// Add accordion loader as dependency of validator loader so window.accordionFormEnhancer is set first
		$scripts = wp_scripts();
		$validatorLoaderHandle = $validatorHelper->getLoaderHandle();
		if (isset($scripts->registered[$validatorLoaderHandle])) {
			$scripts->registered[$validatorLoaderHandle]->deps[] = $accordionHelper->getLoaderHandle();
		}

		$validatorHelper->enqueue([
			'formSelector' => '#mainform',
			'pluginId' => $this->id,
			'nonce' => wp_create_nonce(HookNames::forMethod($this->id, HookNames::SETUP_CHECKLIST)),
			'productAuditEnabled' => $this->isProductAuditEnabled(),
			// The accordion section whose status the audit refreshes — matches ProductsValidator::$section.
			'productAuditRefreshSection' => 'boxes',
		]);

		// Sensitive fields - password visibility toggle with blur effect
		$sensitiveFields = new SensitiveFields($this->id, ['minWidth' => 0], null, null, $this->pluginPath);
		$sensitiveFields->enqueue();

		// Promo slideshow - collects .promo elements into a rotating carousel
		$promoSlideshow = new PromoSlideshow($this->id, [
			'insertAfter' => '#mainform > .oneteamsoftware.notice-info.inline:not(.promo)',
		], $this->pluginPath);
		$promoSlideshow->enqueue();
	}

	/**
	 * Check if the background product dimension audit should run
	 *
	 * Mirrors ProductsValidator::isEnabled() — the hook class has no validator
	 * wiring, so keep the option key and default in sync with it.
	 *
	 * @return bool True when the Validate Products option is on (default)
	 */
	protected function isProductAuditEnabled(): bool
	{
		$settings = (array) get_option('woocommerce_' . $this->id . '_settings', []);

		return filter_var($settings['validateProducts'] ?? 'yes', FILTER_VALIDATE_BOOLEAN);
	}

	/**
	 * Build sections config for the Accordion Form Enhancer
	 *
	 * Maps validation items with their tabId and validation results
	 * into the format expected by AccordionFormEnhancer.js
	 *
	 * @param array|null $results Pre-computed validation results (optional, avoids double-fetch)
	 * @return array<string, array>
	 */
	protected function buildAccordionSectionsConfig(?array $results = null): array
	{
		$items = apply_filters(HookNames::forMethod($this->id, HookNames::CHECKLIST_ITEMS), (new ValidationItemsBase($this->id))->getItems());
		$results = $results ?? $this->getValidationResults();
		$items = $this->filterHiddenSections($items);
		$sections = [];

		foreach ($items as $itemId => $item) {
			$tabId = $item['tabId'] ?? null;
			if (!$tabId) {
				continue;
			}

			// Skip child items — they don't have their own tab
			if (isset($item['parent'])) {
				continue;
			}

			$result = $results[$itemId] ?? [];
			$status = $result['status'] ?? ValidationResult::STATUS_PENDING;
			$statusDescriptions = $item['statusDescriptions'] ?? [];
			$statusDescription = $statusDescriptions[$status] ?? ($result['message'] ?? '');

			$sectionConfig = [
				'tabId' => $tabId,
				'title' => $item['title'] ?? $itemId,
				'status' => $status,
				'statusDescription' => $statusDescription,
			];

			// Add validation details if present
			$details = $result['details'] ?? null;
			if ($details && !empty($details['issues'])) {
				$sectionConfig['issues'] = array_map(static function ($issue) {
					return is_array($issue) ? ($issue['message'] ?? '') : $issue;
				}, $details['issues']);
			}

			if ($details && !empty($details['solution'])) {
				$sectionConfig['solution'] = $details['solution'];
			}

			if ($details && !empty($details['link'])) {
				$sectionConfig['solutionLink'] = $details['link'];
			}

			$sections[$itemId] = $sectionConfig;
		}

		return $sections;
	}

	/**
	 * Filter out sections belonging to hidden advanced tabs
	 *
	 * @param array<string, array> $items Validation items
	 * @return array<string, array> Filtered items
	 */
	protected function filterHiddenSections(array $items): array
	{
		$settings = (array) get_option('woocommerce_' . $this->id . '_settings', []);
		$settings = apply_filters(
			HookNames::forMethod($this->id, HookNames::LOAD_CHECKLIST_SETTINGS),
			$settings,
			'woocommerce_' . $this->id . '_settings'
		);
		if (filter_var($settings['displayAdvancedSettings'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
			return $items;
		}

		$hiddenTabIds = [
			'return_address',
			'automation_title',
			'adjustments_title',
			'shipping_labels_title',
			'multi_vendor_title',
		];

		foreach ($items as $itemId => $item) {
			$tabId = $item['tabId'] ?? '';
			if (in_array($tabId, $hiddenTabIds, true)) {
				unset($items[$itemId]);
			}
		}

		return $items;
	}

	/**
	 * Get current validation results
	 *
	 * @return array<string, array>
	 */
	protected function getValidationResults(): array
	{
		// Use filter to allow PRO version to provide extended items (including license)
		$items = apply_filters(HookNames::forMethod($this->id, HookNames::CHECKLIST_ITEMS), (new ValidationItemsBase($this->id))->getItems());

		// Try to get saved results from option (matching SetupValidationAjax storage)
		$optionKey = $this->getValidationResultsOptionKey();
		$savedResults = get_option($optionKey, null);

		if (is_array($savedResults) && !empty($savedResults)) {
			// Map saved validator results to validation item IDs via section type
			$aggregated = $this->aggregateResultsBySection($savedResults, $items);

			// Merge: use saved results where available, pending for the rest
			$results = [];
			foreach (array_keys($items) as $itemId) {
				if (isset($aggregated[$itemId])) {
					$results[$itemId] = $aggregated[$itemId];
				} else {
					$results[$itemId] = [
						'status' => ValidationResult::STATUS_PENDING,
						'message' => __('Not tested yet', $this->id),
						'details' => null,
					];
				}
			}

			return $results;
		}

		// Return pending status for all items if no saved results
		$results = [];
		foreach (array_keys($items) as $itemId) {
			$results[$itemId] = [
				'status' => ValidationResult::STATUS_PENDING,
				'message' => __('Not tested yet', $this->id),
				'details' => null,
			];
		}

		return $results;
	}

	/**
	 * Resolve the stored validation-results option key for the current settings page.
	 *
	 * @return string
	 */
	protected function getValidationResultsOptionKey(): string
	{
		$instanceId = $this->getValidationResultsInstanceId();
		if ($instanceId > 0) {
			return $this->id . '_' . $instanceId . FormSectionValidatorAjax::RESULTS_OPTION_SUFFIX;
		}

		return $this->id . FormSectionValidatorAjax::RESULTS_OPTION_SUFFIX;
	}

	/**
	 * Resolve the shipping-method instance ID for the current settings page.
	 *
	 * @return int
	 */
	protected function getValidationResultsInstanceId(): int
	{
		if (!empty($this->instance_id)) {
			return (int) $this->instance_id;
		}

		if (!isset($_GET['instance_id'])) {
			return 0;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display context on WC settings page
		return absint(wp_unslash($_GET['instance_id']));
	}

	/**
	 * Aggregate validator results by section type
	 *
	 * Maps validator IDs to validation item IDs using the section/type field.
	 *
	 * @param array<string, array> $results Raw validator results keyed by validator ID
	 * @param array<string, array> $items   Validation items configuration
	 * @return array<string, array> Aggregated results keyed by item ID
	 */
	protected function aggregateResultsBySection(array $results, ?array $items = null): array
	{
		if ($items === null) {
			$items = apply_filters(HookNames::forMethod($this->id, HookNames::CHECKLIST_ITEMS), (new ValidationItemsBase($this->id))->getItems());
		}

		return (new ValidationResultsAggregator())->aggregateResultsBySection($results, $items);
	}

	/**
	 * returns PRO feature suffix for field labels
	 *
	 * @return string
	 */
	protected function getProFeatureSuffix(): string
	{
		$proFeatureSuffix = sprintf(
			' <strong>(%s <a href="%s" target="_blank">%s</a>)</strong>',
			__('Requires', $this->id),
			'https://1teamsoftware.com/product/' . preg_replace('/wc/', 'woocommerce', $this->id) . '-pro/',
			__('PRO Version', $this->id)
		);

		return $proFeatureSuffix;
	}

	/**
	 * returns disabled attribute for PRO feature fields
	 *
	 * @return array
	 */
	protected function getProFeatureAttributes(): array
	{
		$proFeatureAttributes = [
			'disabled' => 'yes'
		];

		return $proFeatureAttributes;
	}
}
