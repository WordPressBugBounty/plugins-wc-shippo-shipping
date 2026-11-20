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

use OneTeamSoftware\WC\Logger\Logger;
use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Validator\Boxes\ProductsValidator;
use OneTeamSoftware\WP\FormSectionValidator\FormSectionValidatorAjax;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use OneTeamSoftware\WP\FormSectionValidator\Validators;
use Throwable;

/**
 * AJAX handlers for setup validation
 *
 * Extends the generic FormSectionValidatorAjax with shipping-specific
 * functionality like test configuration, save tab, and license activation.
 */
class SetupValidationAjax extends FormSectionValidatorAjax
{
	private const SECTION_CHECKBOX_FIELDS = [
		'integration' => ['sandbox'],
		'services' => ['enableServices'],
		'displaySettings' => ['enableLiveShippingRates'],
		'shipping_labels' => ['enableBulkShipmentCreation'],
	];

	private const SPECIAL_POST_FIELDS = ['boxes', 'services'];

	protected Plugin $plugin;

	protected Logger $logger;

	/**
	 * Active section IDs from the current page (null = all sections)
	 *
	 * @var string[]|null
	 */
	protected ?array $activeSections = null;

	/**
	 * Cached validators instance to avoid repeated factory creation
	 */
	protected ?Validators $cachedValidators = null;

	/**
	 * Constructor
	 *
	 * @param Plugin $plugin
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->logger = $plugin->getLogger();

		$id = $plugin->getPluginId();

		parent::__construct(
			$id,
			new Validators(),
			function () {
				return $this->getValidationItems();
			},
			function () {
				$settingsKey = $this->getSettingsOptionKey();
				$settings = get_option($settingsKey, []);
				return is_array($settings) ? $settings : [];
			}
		);

		// Set the WooCommerce field prefix
		$this->setFieldPrefix('woocommerce_' . $id . '_');

		// Set default checkbox fields via filter
		$checkboxFields = apply_filters(HookNames::forMethod($id, HookNames::CHECKLIST_CHECKBOX_FIELDS), [
			'enableServices',
			'enableLiveShippingRates',
			'enableBulkShipmentCreation',
			'sandbox',
		]);
		$this->setCheckboxFields($checkboxFields);
	}

	/**
	 * Register AJAX handlers
	 *
	 * Registers parent generic handlers plus shipping-specific ones.
	 *
	 * @return void
	 */
	public function register(): void
	{
		// Register generic handlers from parent (validate_section, check_status)
		parent::register();

		// Register shipping-specific handlers
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::TEST_CONFIGURATION), [$this, 'onTestConfiguration']);
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::VALIDATE_TAB), [$this, 'onValidateTab']);
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::SAVE_TAB), [$this, 'onSaveTab']);
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::ACTIVATE_LICENSE), [$this, 'onActivateLicense']);
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::RUN_PRODUCT_AUDIT), [$this, 'onRunProductAudit']);
	}

	/**
	 * Handle the generic validate-section AJAX request.
	 *
	 * Overrides the parent handler purely to add the capability guard the parent
	 * lacks; the parent still performs its own nonce check and validation logic.
	 *
	 * @return void
	 */
	public function onValidateSection(): void
	{
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		parent::onValidateSection();
	}

	/**
	 * Handle test configuration AJAX request
	 *
	 * Runs full validation including API calls and rate testing.
	 *
	 * @return void
	 */
	public function onTestConfiguration(): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'onTestConfiguration');

		// Verify nonce + capability
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		try {
			// Load settings BEFORE setting activeSections so that checkbox defaults
			// are applied (unchecked checkboxes → 'no'). onTestConfiguration receives
			// the full form, so all checkboxes are present (or absent = unchecked).
			$settings = $this->loadSettings();

			// Now set activeSections for filtering validators / merging results
			// Nonce verified above; wp_unslash() is safe on scalars and arrays alike. Sanitization happens
			// via array_map('sanitize_text_field', ...) on the next line, which the sniff cannot see through.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$rawSections = isset($_POST['activeSections']) ? wp_unslash($_POST['activeSections']) : null;
			$this->activeSections = is_array($rawSections) ? array_map('sanitize_text_field', $rawSections) : null;

			// Try to activate license before validation if a license key is present in POST
			// This ensures license validation passes on first save when key is entered
			$this->tryActivateLicenseFromSettings($settings);

			// Get validators and run validation
			$validators = $this->getValidators();

			if ($this->activeSections !== null) {
				// Only validate sections present on the current page
				$allowedIdentifiers = $this->buildAllowedValidatorIdentifiers($this->activeSections);
				// @codingStandardsIgnoreLine
				$this->logger->debug(__FILE__, __LINE__, 'onTestConfiguration - filtering to active sections: %s', implode(', ', $this->activeSections));
				$validationResults = $validators->validateForItems($settings, $allowedIdentifiers);
			} else {
				$validationResults = $validators->validate($settings);
			}

			// Convert ValidationResult objects to arrays (uses JsonSerializable)
			$results = array_map(fn($result) => $result->jsonSerialize(), $validationResults);

			// Fill in pass for items whose validators were all disabled
			$items = $this->getValidationItems();
			$sections = $this->activeSections ?? array_unique(array_filter(
				array_map(fn($v) => $v->getSection(), $this->getValidators()->getAll()),
				static fn($section) => !empty($section)
			));
			foreach ($sections as $activeSection) {
				$results = $this->fillPassForEmptySection($results, $activeSection, $items);
			}

			// Save results — merge with existing when only validating a subset of sections
			if ($this->activeSections !== null) {
				$existingResults = $this->getSavedResults() ?? [];
				foreach ($this->activeSections as $activeSection) {
					$existingResults = $this->clearSectionResults($existingResults, $activeSection);
				}
				$this->saveResults(array_merge($existingResults, $results));
			} else {
				$this->saveResults($results);
			}

			// Aggregate results by section for JavaScript display
			// This maps validators to their corresponding validation items
			// e.g., services_rates -> services_configured (both have section='services')
			$aggregatedResults = $this->aggregateResultsBySection($results);

			// Calculate summary based on aggregated results
			$summary = $this->calculateSummary($aggregatedResults);

			$this->sendSuccessResponse([
				'results' => $aggregatedResults,
				'summary' => $summary,
			]);
		} catch (Throwable $e) {
			$this->logger->debug(__FILE__, __LINE__, 'Validation error: %s at %s:%d', $e->getMessage(), $e->getFile(), $e->getLine());
			$this->sendErrorResponse([
				'message' => __('Validation failed: ', $this->id) . $e->getMessage(),
			]);
		}
	}

	/**
	 * Handle check status AJAX request
	 *
	 * Quick status check without API calls. Returns cached or pending status.
	 *
	 * @return void
	 */
	public function onCheckStatus(): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'onCheckStatus');

		// Verify nonce + capability
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		// Try to get cached results first
		$savedResults = $this->pruneInactiveSavedResults($this->getSavedResults() ?? []);

		if (empty($savedResults) || !$this->hasCompleteResults($savedResults)) {
			// No cached results or incomplete — run full validation using saved settings
			$savedResults = $this->runFullValidation();
		}

		if (empty($savedResults)) {
			// Validation returned nothing (e.g., no validators configured)
			$aggregatedResults = $this->getPendingStatus();
		} else {
			// Always refresh license status since it can change between validation runs
			$savedResults = $this->refreshLicenseResults($savedResults);

			// Aggregate raw results by section for JavaScript display
			$aggregatedResults = $this->aggregateResultsBySection($savedResults);
		}

		// Calculate summary based on aggregated results
		// Items without results are counted as 'info' in calculateSummary
		$summary = $this->calculateSummary($aggregatedResults);

		$this->sendSuccessResponse([
			'results' => $aggregatedResults,
			'summary' => $summary,
		]);
	}

	/**
	 * Handle validate tab AJAX request
	 *
	 * Validates only validators for a specific tab/section.
	 * This is faster than full validation when navigating between tabs.
	 *
	 * @return void
	 */
	public function onValidateTab(): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'onValidateTab');

		// Verify nonce + capability
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		try {
			// Get section from POST - can be tabId (e.g., 'integration_title') or section name (e.g., 'integration')
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			$tabId = sanitize_text_field(wp_unslash($_POST['tabId'] ?? ''));
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			$section = sanitize_text_field(wp_unslash($_POST['section'] ?? ''));

			// Convert tabId to section if needed (strip '_title' suffix)
			if (empty($section) && !empty($tabId)) {
				$section = $this->resolveSectionFromTabId($tabId);
			}

			if (empty($section)) {
				$this->sendErrorResponse([
					'message' => __('No section specified for validation.', $this->id),
				]);
				return;
			}

			$this->logger->debug(__FILE__, __LINE__, 'onValidateTab - section: %s', $section);

			// Tab validation is always partial (single section) —
			// set activeSections so checkbox defaults are skipped
			$this->activeSections = [$section];

			// Load settings
			$settings = $this->loadSettings();

			// For license section, try to activate license before validation
			if ($section === ValidationItemsBase::ITEM_LICENSE) {
				$this->tryActivateLicenseFromSettings($settings);
			}

			// Get validators and run section-specific validation
			$validators = $this->getValidators();
			$validationResults = $validators->validateSection($settings, $section);

			// Convert ValidationResult objects to arrays
			$newResults = array_map(fn($result) => $result->jsonSerialize(), $validationResults);

			// Load items once for reuse in aggregation calls
			$items = $this->getValidationItems();

			// Fill in pass for items whose validators were all disabled
			$newResults = $this->fillPassForEmptySection($newResults, $section, $items);

			// Clear stale results for this section's validators, then merge
			$existingResults = $this->getSavedResults() ?? [];
			$existingResults = $this->clearSectionResults($existingResults, $section);
			$mergedResults = array_merge($existingResults, $newResults);

			// Aggregate the new section results for JavaScript display
			// Include failures in the response so users can see what needs to be fixed
			$sectionResults = $this->aggregateResultsBySection($newResults, $items);

			// Save all results including failures so they persist across page reloads
			$this->saveResults($mergedResults);

			// Calculate summary from merged results
			$allAggregated = $this->aggregateResultsBySection($mergedResults, $items);
			$summary = $this->calculateSummary($allAggregated);

			$this->sendSuccessResponse([
				'results' => $sectionResults,
				'summary' => $summary,
				'section' => $section,
			]);
		} catch (Throwable $e) {
			$this->logger->debug(__FILE__, __LINE__, 'Tab validation error: %s at %s:%d', $e->getMessage(), $e->getFile(), $e->getLine());
			$this->sendErrorResponse([
				'message' => __('Tab validation failed: ', $this->id) . $e->getMessage(),
			]);
		}
	}

	/**
	 * Handle save tab AJAX request
	 *
	 * Saves form data for the current tab and then validates it.
	 * Called when user clicks "Next/Continue" to persist settings before navigating.
	 *
	 * @return void
	 */
	public function onSaveTab(): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'onSaveTab');

		// Verify nonce + capability
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		try {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			$section = sanitize_text_field(wp_unslash($_POST['section'] ?? ''));
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			$tabId = sanitize_text_field(wp_unslash($_POST['tabId'] ?? ''));

			if (empty($section) && !empty($tabId)) {
				$section = $this->resolveSectionFromTabId($tabId);
			}

			if (empty($section)) {
				$this->sendErrorResponse([
					'message' => __('No section specified.', $this->id),
				]);
				return;
			}

			// Save tab validates a single section — set activeSections so checkbox
			// defaults are NOT applied. Without this, checkboxes not present in POST
			// (e.g., enableLiveShippingRates on shipping zone pages) get forced to 'no',
			// overriding the saved DB value and breaking rate tests.
			$this->activeSections = [$section];

			// Save settings so that changes made in the section are persisted
			// when navigating away (Next/Back). The full form data is in POST
			// because the accordion keeps all sections in the DOM.
			// For sections with needsRefresh (API credentials, license), the JS
			// triggers a full WooCommerce form submit instead, which handles
			// password fields correctly.
			$this->saveSettingsViaShippingMethod();

			// Load merged settings for validation
			$settings = $this->loadSettings();

			// For license section, try to activate license before validating
			if ($section === ValidationItemsBase::ITEM_LICENSE) {
				$this->tryActivateLicenseFromSettings($settings);
			}

			// Validate the section
			$validators = $this->getValidators();
			$validationResults = $validators->validateSection($settings, $section);
			$newResults = array_map(fn($result) => $result->jsonSerialize(), $validationResults);

			// Load items once for reuse in aggregation calls
			$items = $this->getValidationItems();

			// Fill in pass for items whose validators were all disabled
			$newResults = $this->fillPassForEmptySection($newResults, $section, $items);

			// Clear stale results for this section's validators, then merge
			$existingResults = $this->getSavedResults() ?? [];
			$existingResults = $this->clearSectionResults($existingResults, $section);
			$mergedResults = array_merge($existingResults, $newResults);

			// Aggregate section results for JS
			$sectionResults = $this->aggregateResultsBySection($newResults, $items);

			// Save all results including failures so they persist across page reloads
			$this->saveResults($mergedResults);

			// Calculate summary from merged results
			$allAggregated = $this->aggregateResultsBySection($mergedResults, $items);
			$summary = $this->calculateSummary($allAggregated);

			$response = [
				'results' => $sectionResults,
				'summary' => $summary,
				'section' => $section,
			];

			// Signal JS to trigger a full form save + reload for sections
			// that require the page to reinitialize (e.g., license activation
			// changes which SettingsForm class is used)
			if ($section === 'license') {
				$response['needsRefresh'] = true;
			}

			$this->sendSuccessResponse($response);
		} catch (Throwable $e) {
			$this->logger->debug(__FILE__, __LINE__, 'Save tab error: %s at %s:%d', $e->getMessage(), $e->getFile(), $e->getLine());
			$this->sendErrorResponse([
				'message' => __('Save failed: ', $this->id) . $e->getMessage(),
			]);
		}
	}

	/**
	 * Handle license activation AJAX request
	 *
	 * Lightweight endpoint to activate license without full form validation.
	 * Uses a filter to allow PRO version to handle the actual activation.
	 *
	 * @return void
	 */
	public function onActivateLicense(): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'onActivateLicense');

		// Verify nonce + capability
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		try {
			// Get license key from POST
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			$licenseKey = sanitize_text_field(wp_unslash($_POST['licenseKey'] ?? ''));

			if (empty($licenseKey)) {
				$this->sendErrorResponse([
					'message' => __('No license key provided.', $this->id),
				]);
				return;
			}

			$this->logger->debug(__FILE__, __LINE__, 'onActivateLicense - attempting to activate license');

			// If already activated (e.g., by validateTab's tryActivateLicenseFromSettings),
			// skip re-activation to avoid deleting saved validation results
			if (method_exists($this->plugin, 'isActivated') && $this->plugin->isActivated()) {
				$this->logger->debug(__FILE__, __LINE__, 'onActivateLicense - already activated, skipping');
				$this->sendSuccessResponse([
					'success' => true,
					'activated' => true,
					'needsRefresh' => true,
					'message' => __('License is already activated.', $this->id),
				]);
				return;
			}

			// Use filter to allow PRO version to handle activation
			// Base plugin just returns not supported
			$result = apply_filters(HookNames::forMethod($this->id, HookNames::ACTIVATE_LICENSE), [
				'success' => false,
				'activated' => false,
				'message' => __('License activation is not available in this version.', $this->id),
			], $licenseKey);

			if ($result['success']) {
				// Clear only the license section results so the next onCheckStatus re-evaluates
				// the license status, while preserving other sections' cached results
				$this->clearLicenseSectionResults();

				$this->sendSuccessResponse($result);
			} else {
				$this->sendErrorResponse($result);
			}
		} catch (Throwable $e) {
			$this->logger->debug(__FILE__, __LINE__, 'License activation error: %s at %s:%d', $e->getMessage(), $e->getFile(), $e->getLine());
			$this->sendErrorResponse([
				'message' => __('License activation failed: ', $this->id) . $e->getMessage(),
			]);
		}
	}

	/**
	 * Handle product audit AJAX request
	 *
	 * Computes at most ONE missing product count per call so no single request
	 * runs longer than a single catalog query on large stores. The browser
	 * loops this endpoint until the response reports nothing was computed.
	 * When the product validator is disabled or absent this is a no-op.
	 *
	 * @return void
	 */
	public function onRunProductAudit(): void
	{
		// Verify nonce + capability
		if (!$this->verifyNonceAndCapability()) {
			return;
		}

		$validator = $this->getValidators()->get(ProductsValidator::VALIDATOR_ID);
		if (!$validator instanceof ProductsValidator || !$validator->isEnabled($this->loadSettings())) {
			$this->sendSuccessResponse([
				'computed' => null,
			]);
			return;
		}

		$this->sendSuccessResponse([
			'computed' => $validator->computeNextMissingCount(),
		]);
	}

	/**
	 * Guard an AJAX request: require a valid nonce AND that the current user may
	 * manage shipping settings. Sends the appropriate error response and returns
	 * false on failure, so each handler can simply `return`.
	 *
	 * @return bool
	 */
	protected function verifyNonceAndCapability(): bool
	{
		if (!$this->verifyNonce()) {
			$this->sendErrorResponse([
				'message' => __('Invalid security token. Please refresh the page and try again.', $this->id),
			]);
			return false;
		}

		if (!current_user_can('manage_woocommerce')) {
			$this->sendErrorResponse([
				'message' => __('You do not have permission to perform this action.', $this->id),
			]);
			return false;
		}

		return true;
	}

	/**
	 * Run full validation using saved settings and cache the results
	 *
	 * Used when no cached results exist (first load, or after cache cleared).
	 * Validates all sections using saved settings (no POST form data).
	 *
	 * @return array<string, array> Validation results keyed by validator ID
	 */
	protected function runFullValidation(): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'runFullValidation: no cached results, running full validation');

		$settings = $this->loadSettings();
		$this->tryActivateLicenseFromSettings($settings);

		$validators = $this->getValidators();
		$validationResults = $validators->validate($settings);

		$results = array_map(fn($result) => $result->jsonSerialize(), $validationResults);

		// Fill in pass for items whose validators were all disabled
		$items = $this->getValidationItems();
		$sections = array_unique(array_filter(
			array_map(fn($v) => $v->getSection(), $validators->getAll()),
			static fn($section) => !empty($section)
		));
		foreach ($sections as $section) {
			$results = $this->fillPassForEmptySection($results, $section, $items);
		}

		$this->saveResults($results);

		return $results;
	}

	/**
	 * Re-validates the license section and merges fresh results into cached results.
	 *
	 * License status can change between validation runs (activation, expiry, etc.)
	 * so the cached result may be stale. This re-runs license validators to ensure
	 * the accordion header always reflects the current license state.
	 *
	 * @param array $savedResults Cached validation results
	 * @return array Updated results with fresh license status
	 */
	protected function refreshLicenseResults(array $savedResults): array
	{
		$licenseValidators = $this->getValidators()->getBySection(ValidationItemsBase::ITEM_LICENSE);
		if (empty($licenseValidators)) {
			return $savedResults;
		}

		$settings = $this->loadSettings();
		$changed = false;

		foreach ($licenseValidators as $validator) {
			if ($validator->isEnabled($settings)) {
				$result = $validator->validate($settings);
				$serialized = $result->jsonSerialize();
				if (($savedResults[$validator->getId()] ?? null) !== $serialized) {
					$savedResults[$validator->getId()] = $serialized;
					$changed = true;
				}
			}
		}

		if ($changed) {
			$this->saveResults($savedResults);
		}

		return $savedResults;
	}

	/**
	 * Check if cached results cover all enabled validators
	 *
	 * @param array<string, array> $savedResults Cached results
	 * @return bool True if all enabled validators have results
	 */
	protected function hasCompleteResults(array $savedResults): bool
	{
		$settings = $this->loadSettings();

		foreach ($this->getValidators()->getAll() as $validator) {
			if ($validator->isEnabled($settings) && !isset($savedResults[$validator->getId()])) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Remove cached results for validators that no longer apply.
	 *
	 * Cached checklist results can become stale when features are disabled or an
	 * extension stops registering a validator. Keeping those results causes the
	 * accordion to show outdated failures even though the validator is no longer
	 * active for the current settings.
	 *
	 * @param array<string, array> $savedResults Cached validation results
	 * @return array<string, array> Pruned validation results
	 */
	protected function pruneInactiveSavedResults(array $savedResults): array
	{
		if (empty($savedResults)) {
			return $savedResults;
		}

		$settings = $this->loadSettings();
		$validators = $this->getValidators();
		$prunedResults = $savedResults;

		foreach (array_keys($savedResults) as $resultId) {
			$validator = $validators->get($resultId);
			if ($validator === null || !$validator->isEnabled($settings)) {
				unset($prunedResults[$resultId]);
			}
		}

		if ($prunedResults !== $savedResults) {
			$this->saveResults($prunedResults);
		}

		return $prunedResults;
	}

	/**
	 * Clear only the license section's cached results
	 *
	 * Preserves all other sections' results so they don't revert to pending (grey).
	 * The license section will be re-evaluated on the next onCheckStatus call
	 * via refreshLicenseResults().
	 *
	 * @return void
	 */
	protected function clearLicenseSectionResults(): void
	{
		$savedResults = $this->getSavedResults();
		if ($savedResults === null) {
			return;
		}

		$savedResults = $this->clearSectionResults($savedResults, ValidationItemsBase::ITEM_LICENSE);
		$this->saveResults($savedResults);
	}

	/**
	 * Try to activate license from settings before validation
	 *
	 * When the user enters a license key and clicks Save, the key is in the POST data
	 * but hasn't been activated yet. This method attempts activation so that
	 * the subsequent license validation can pass on the same request.
	 *
	 * @param array $settings Merged settings (saved + POST form values)
	 * @return void
	 */
	protected function tryActivateLicenseFromSettings(array $settings): void
	{
		$licenseKey = $settings['licenseKey'] ?? '';
		if (empty($licenseKey)) {
			return;
		}

		$this->logger->debug(__FILE__, __LINE__, 'tryActivateLicenseFromSettings - attempting activation before validation');

		// Use the same filter as onActivateLicense to delegate to PRO plugin
		$result = apply_filters(HookNames::forMethod($this->id, HookNames::ACTIVATE_LICENSE), [
			'success' => false,
			'activated' => false,
		], $licenseKey);

		if (!empty($result['activated'])) {
			$this->logger->debug(__FILE__, __LINE__, 'tryActivateLicenseFromSettings - license activated successfully');
			$this->clearLicenseSectionResults();
		}
	}

	/**
	 * Save settings via WooCommerce shipping method's proper field processing
	 *
	 * Uses the shipping method's get_post_data() which validates and casts field types
	 * correctly (e.g., checkboxes become 'yes'/'no', filters are applied).
	 * This prevents saving raw form strings that would crash typed properties.
	 *
	 * @return bool True if settings were saved successfully
	 */
	protected function saveSettingsViaShippingMethod(): bool
	{
		// Skip saving for shipping zone (instance) context — instance settings
		// are saved by WooCommerce's own mechanism via the Save button.
		// Saving here would corrupt global settings with instance-specific form data.
		$instanceId = $this->getCurrentInstanceId();
		if ($instanceId > 0) {
			$this->logger->debug(__FILE__, __LINE__, 'saveSettingsViaShippingMethod - skipping save for shipping zone instance: %d', $instanceId);
			return true;
		}

		// Merge POST values directly into saved settings without instantiating
		// the shipping method. Instantiation triggers initFormFields() which
		// calls adapter API (GetCarriers etc.) — too expensive for tab saves.
		$optionKey = 'woocommerce_' . $this->id . '_settings';
		$existingSettings = get_option($optionKey, []);

		if (!is_array($existingSettings)) {
			$existingSettings = [];
		}

		// Extract our plugin's form values from POST
		$prefix = 'woocommerce_' . $this->id . '_';
		$newValues = [];

		foreach ($_POST as $key => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			if (strpos($key, $prefix) === 0) {
				$fieldKey = substr($key, strlen($prefix));
				$this->parseNestedFieldName($fieldKey, wp_unslash($value), $newValues);
			}
		}

		foreach (self::SPECIAL_POST_FIELDS as $fieldName) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			if (isset($_POST[$fieldName]) && is_array($_POST[$fieldName])) {
				// sanitizeValue() sanitizes every array member recursively.
				// Nonce verified above; sanitizeValue() sanitizes every array member recursively.
				// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$newValues[$fieldName] = $this->sanitizeValue(wp_unslash($_POST[$fieldName]));
			}
		}

		$newValues = $this->applyCurrentSectionCheckboxDefaults($newValues, $prefix);

		if (empty($newValues)) {
			$this->logger->debug(__FILE__, __LINE__, 'saveSettingsViaShippingMethod - no form values found in POST');
			return false;
		}

		$settings = array_merge($existingSettings, $newValues);

		$this->logger->debug(__FILE__, __LINE__, 'saveSettingsViaShippingMethod - saving %d values', count($newValues));

		$settings = apply_filters(
			HookNames::forMethod($this->id, HookNames::BEFORE_SETTINGS_SAVE),
			$settings,
			$existingSettings
		);
		return update_option($optionKey, $settings);
	}

	/**
	 * Get unified validators registry
	 *
	 * Creates validators using factory and allows extensions to add custom validators.
	 *
	 * @return Validators
	 */
	protected function getValidators(): Validators
	{
		if ($this->cachedValidators !== null) {
			return $this->cachedValidators;
		}

		$validators = $this->plugin->getValidatorsFactory()->createValidatorsForSetupValidation();

		// Allow extensions to add/remove validators
		$this->cachedValidators = apply_filters(HookNames::forMethod($this->id, HookNames::CHECKLIST_VALIDATORS), $validators, $this->plugin);

		return $this->cachedValidators;
	}

	/**
	 * Load settings for current instance
	 *
	 * Merges form values from POST with saved settings to allow
	 * validation of pending changes before save.
	 *
	 * @return bool
	 */
	protected function shouldApplyCheckboxDefaults(): bool
	{
		return $this->activeSections === null;
	}

	/**
	 * Merge form values and apply checkbox defaults relevant to the current section.
	 *
	 * Full-form validation can safely default every known checkbox. Section-scoped
	 * validation must only default checkbox fields that belong to the active
	 * section, otherwise unrelated hidden fields on partial pages would be reset.
	 *
	 * @param array $settings Existing settings
	 * @return array Settings merged with posted form values
	 */
	protected function mergeFormValues(array $settings): array
	{
		$settings = parent::mergeFormValues($settings);

		$settings = $this->applyCurrentSectionCheckboxDefaults($settings, $this->fieldPrefix);

		// Also handle special fields that don't use the WooCommerce prefix:
		// - boxes: array of box configurations (boxes[idx][field])
		// - services: array of service configurations (services[id][field])
		foreach (self::SPECIAL_POST_FIELDS as $fieldName) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			if (isset($_POST[$fieldName]) && is_array($_POST[$fieldName])) {
				// sanitizeValue() sanitizes every array member recursively.
				// Nonce verified above; sanitizeValue() sanitizes every array member recursively.
				// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$settings[$fieldName] = $this->sanitizeValue(wp_unslash($_POST[$fieldName]));
			}
		}

		return $settings;
	}

	/**
	 * Return checkbox fields that should default to "no" for the current request.
	 *
	 * @return string[]
	 */
	protected function getCheckboxFieldsForCurrentRequest(): array
	{
		if ($this->activeSections === null) {
			return $this->checkboxFields;
		}

		$checkboxFields = [];
		foreach ($this->activeSections as $section) {
			$checkboxFields = array_merge($checkboxFields, self::SECTION_CHECKBOX_FIELDS[$section] ?? []);
		}

		return array_values(array_unique($checkboxFields));
	}

	/**
	 * Apply "unchecked means no" defaults for checkbox fields owned by the active section.
	 *
	 * @param array<string, mixed> $values
	 * @param string               $prefix
	 * @return array<string, mixed>
	 */
	protected function applyCurrentSectionCheckboxDefaults(array $values, string $prefix): array
	{
		if ($this->activeSections === null || $prefix === '') {
			return $values;
		}

		foreach ($this->getCheckboxFieldsForCurrentRequest() as $checkboxField) {
			$fullKey = $prefix . $checkboxField;
			if (!isset($_POST[$fullKey])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
				$values[$checkboxField] = 'no';
			}
		}

		return $values;
	}

	/**
	 * Clear validation results for a specific section
	 *
	 * @param array<string, array> $results Existing results
	 * @param string              $section Section to clear
	 * @return array<string, array> Filtered results
	 */
	protected function clearSectionResults(array $results, string $section): array
	{
		foreach ($this->getValidators()->getBySection($section) as $validator) {
			unset($results[$validator->getId()]);
		}

		foreach ($results as $resultId => $result) {
			if (($result['section'] ?? null) === $section) {
				unset($results[$resultId]);
			}
		}

		return $results;
	}

	/**
	 * Load settings with PRO-specific filter applied
	 *
	 * @return array<string, mixed> Settings
	 */
	protected function loadSettings(): array
	{
		$settings = parent::loadSettings();

		// Apply filter for PRO-specific settings loading
		$settingsKey = $this->getSettingsOptionKey();
		return apply_filters(HookNames::forMethod($this->id, HookNames::LOAD_CHECKLIST_SETTINGS), $settings, $settingsKey);
	}

	/**
	 * Get pending status for all validators
	 *
	 * @return array<string, array>
	 */
	protected function getPendingStatus(): array
	{
		$validators = $this->getValidators();
		$settings = $this->loadSettings();
		$results = [];

		foreach ($validators->getAll() as $validator) {
			if ($validator->isEnabled($settings)) {
				$results[$validator->getId()] = [
					'status' => ValidationResult::STATUS_PENDING,
					'message' => __('Not tested yet', $this->id),
					'details' => null,
				];
			}
		}

		return $results;
	}

	/**
	 * Filter items for summary calculation
	 *
	 * Excludes items belonging to hidden advanced tabs and items
	 * not present on the current page (when active sections are set).
	 *
	 * @param array<string, array> $items   Validation items
	 * @param array<string, array> $results Results array (passed by reference for filtering)
	 * @return array<string, array> Filtered items
	 */
	protected function filterSummaryItems(array $items, array &$results): array
	{
		// Filter by active sections (e.g., zone instance page only shows boxes + services)
		if ($this->activeSections !== null) {
			$activeSet = array_flip($this->activeSections);
			$filteredItems = [];

			foreach ($items as $itemId => $item) {
				if (isset($activeSet[$itemId])) {
					$filteredItems[$itemId] = $item;
				} else {
					if (!empty($item['children'])) {
						foreach (array_keys($item['children']) as $childId) {
							unset($results[$childId]);
						}
					}
					unset($results[$itemId]);
				}
			}

			return $filteredItems;
		}

		// Filter hidden advanced tabs (main settings page)
		$settingsKey = 'woocommerce_' . $this->id . '_settings';
		$settings = (array) get_option($settingsKey, []);
		$settings = apply_filters(HookNames::forMethod($this->id, HookNames::LOAD_CHECKLIST_SETTINGS), $settings, $settingsKey);
		if (!filter_var($settings['displayAdvancedSettings'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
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
					if (!empty($item['children'])) {
						foreach (array_keys($item['children']) as $childId) {
							unset($items[$childId]);
							unset($results[$childId]);
						}
					}

					unset($items[$itemId]);
					unset($results[$itemId]);
				}
			}
		}

		return $items;
	}

	/**
	 * Build the set of allowed validator identifiers from active section item IDs
	 *
	 * Maps item IDs to both the item type and any children types,
	 * so validators can be matched by either their ID or section.
	 *
	 * @param string[] $activeSections Active item IDs from the page
	 * @return string[] Unique set of validator IDs and section names
	 */
	protected function buildAllowedValidatorIdentifiers(array $activeSections): array
	{
		$items = $this->getValidationItems();
		$allowed = [];

		foreach ($activeSections as $itemId) {
			$allowed[] = $itemId;

			if (isset($items[$itemId])) {
				$allowed[] = $items[$itemId]['type'] ?? $itemId;

				// Include the section derived from tabId so validators that share
				// the same section but have different IDs are also included
				// (e.g., ShippingZonesValidator has section='displaySettings' while
				// the item type is 'cart_rates')
				$tabId = $items[$itemId]['tabId'] ?? '';
				if (!empty($tabId)) {
					$allowed[] = preg_replace('/_title$/', '', $tabId);
				}

				// Include children types so child validators also run
				if (!empty($items[$itemId]['children'])) {
					foreach ($items[$itemId]['children'] as $childId => $child) {
						$allowed[] = $childId;
						$allowed[] = $child['type'] ?? $childId;
					}
				}
			}
		}

		return array_unique($allowed);
	}

	/**
	 * Aggregate validation results by section
	 *
	 * Overrides parent to add logging.
	 *
	 * @param array<string, array> $results Raw validator results keyed by validator ID
	 * @param array<string, array>|null $items   Optional validation items override
	 * @return array<string, array> Aggregated results keyed by item ID
	 */
	protected function aggregateResultsBySection(array $results, ?array $items = null): array
	{
		if ($items === null) {
			$items = $this->getValidationItems();
		}

		return (new ValidationResultsAggregator())->aggregateResultsBySection($results, $items);
	}

	/**
	 * Get validation items
	 *
	 * Uses a filter to allow PRO version to provide its own items.
	 * Defaults to ValidationItemsBase for non-PRO versions.
	 *
	 * @return array<string, array>
	 */
	protected function getValidationItems(): array
	{
		$items = (new ValidationItemsBase($this->id))->getItems();

		// Allow PRO version to provide extended items (e.g., (new ValidationItemsPro($this->id))->getItems())
		return apply_filters(HookNames::forMethod($this->id, HookNames::CHECKLIST_ITEMS), $items);
	}

	/**
	 * Resolve section item key from a tabId
	 *
	 * The JS sends the WooCommerce tabId (e.g., 'integration_title') but
	 * the validation items use their own keys (e.g., 'api_credentials').
	 * This looks up the item whose tabId matches and returns its key.
	 * Falls back to stripping '_title' suffix if no match is found.
	 *
	 * @param string $tabId Tab ID from the form
	 * @return string Resolved section key
	 */
	protected function resolveSectionFromTabId(string $tabId): string
	{
		// Strip _title suffix to get the validator section name
		// e.g., 'integration_title' → 'integration'
		return preg_replace('/_title$/', '', $tabId);
	}

	/**
	 * Resolve the option key that stores settings for the current request context.
	 *
	 * @return string
	 */
	protected function getSettingsOptionKey(): string
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
		$settingsKey = sanitize_key((string) ($_POST['settingsKey'] ?? ''));
		if ($settingsKey !== '') {
			$pattern = '/^woocommerce_' . preg_quote($this->id, '/') . '(?:_\d+)?_settings$/';
			if (preg_match($pattern, $settingsKey) === 1) {
				return $settingsKey;
			}
		}

		$instanceId = $this->getCurrentInstanceId();
		if ($instanceId > 0) {
			return 'woocommerce_' . $this->id . '_' . $instanceId . '_settings';
		}

		return 'woocommerce_' . $this->id . '_settings';
	}

	/**
	 * Resolve the shipping-method instance from the current request, if any.
	 *
	 * @return int
	 */
	protected function getCurrentInstanceId(): int
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
		if (isset($_POST['instance_id'])) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
			return absint(wp_unslash($_POST['instance_id']));
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
		$settingsKey = sanitize_key((string) ($_POST['settingsKey'] ?? ''));
		if ($settingsKey !== '') {
			$pattern = '/^woocommerce_' . preg_quote($this->id, '/') . '_(\d+)_settings$/';
			if (preg_match($pattern, $settingsKey, $matches) === 1) {
				return (int) $matches[1];
			}
		}

		return 0;
	}

	/**
	 * Get option key for storing results.
	 *
	 * @return string
	 */
	protected function getResultsOptionKey(): string
	{
		$instanceId = $this->getCurrentInstanceId();
		if ($instanceId > 0) {
			return $this->id . '_' . $instanceId . static::RESULTS_OPTION_SUFFIX;
		}

		return parent::getResultsOptionKey();
	}
}
