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

namespace OneTeamSoftware\WP\FormSectionValidator;

use Throwable;

/**
 * Generic AJAX handler for section-based form validation
 *
 * Handles AJAX requests for validating form sections, checking status,
 * and persisting validation results.
 */
class FormSectionValidatorAjax
{
	/**
	 * Nonce action name
	 */
	protected const NONCE_ACTION = 'setup_checklist';

	/**
	 * Suffix for the option key used to store validation results
	 */
	public const RESULTS_OPTION_SUFFIX = '_checklist_results';

	/**
	 * Plugin/form identifier
	 */
	protected string $id;

	/**
	 * Validators registry
	 */
	protected Validators $validators;

	/**
	 * @var callable
	 */
	protected $itemsProvider;

	/**
	 * @var callable
	 */
	protected $settingsLoader;

	/**
	 * @var string[]
	 */
	protected array $checkboxFields = [];

	/**
	 * Field name prefix used in form inputs
	 */
	protected string $fieldPrefix = '';

	/**
	 * Constructor
	 *
	 * @param string     $id             Plugin/form identifier
	 * @param Validators $validators     Validators registry
	 * @param callable   $itemsProvider  Callable that returns checklist items array
	 * @param callable   $settingsLoader Callable that returns current settings array
	 */
	public function __construct(string $id, Validators $validators, callable $itemsProvider, callable $settingsLoader)
	{
		$this->id = $id;
		$this->validators = $validators;
		$this->itemsProvider = $itemsProvider;
		$this->settingsLoader = $settingsLoader;
	}

	/**
	 * Register AJAX handlers
	 *
	 * @return void
	 */
	public function register(): void
	{
		add_action('wp_ajax_' . $this->id . '_validate_section', [$this, 'onValidateSection']);
		add_action('wp_ajax_' . $this->id . '_check_status', [$this, 'onCheckStatus']);
	}

	/**
	 * Set checkbox fields that need special handling
	 *
	 * Browsers don't submit unchecked checkboxes, so these fields need to be
	 * explicitly set to 'no' when missing from POST during form submission.
	 *
	 * @param string[] $fields Array of checkbox field names
	 * @return void
	 */
	public function setCheckboxFields(array $fields): void
	{
		$this->checkboxFields = $fields;
	}

	/**
	 * Set the field name prefix used in form inputs
	 *
	 * @param string $prefix Field prefix (e.g., 'woocommerce_myplugin_')
	 * @return void
	 */
	public function setFieldPrefix(string $prefix): void
	{
		$this->fieldPrefix = $prefix;
	}

	/**
	 * Get status priority mapping (higher = worse)
	 *
	 * @return array<string, int>
	 */
	public static function getStatusPriority(): array
	{
		return [
			ValidationResult::STATUS_PENDING => 0,
			ValidationResult::STATUS_PASS => 1,
			ValidationResult::STATUS_INFO => 2,
			ValidationResult::STATUS_WARNING => 3,
			ValidationResult::STATUS_FAIL => 4,
		];
	}

	/**
	 * Handle validate section AJAX request
	 *
	 * Validates only validators for a specific tab/section.
	 *
	 * @return void
	 */
	public function onValidateSection(): void
	{
		// Verify nonce
		if (!$this->verifyNonce()) {
			$this->sendErrorResponse([
				'message' => 'Invalid security token. Please refresh the page and try again.',
			]);
			return;
		}

		try {
			// Get section from POST - can be tabId (e.g., 'integration_title') or section name (e.g., 'integration')
			$tabId = sanitize_text_field(wp_unslash($_POST['tabId'] ?? ''));
			$section = sanitize_text_field(wp_unslash($_POST['section'] ?? ''));

			// Convert tabId to section if needed (strip '_title' suffix)
			if (empty($section) && !empty($tabId)) {
				$section = static::sectionFromTabId($tabId);
			}

			if (empty($section)) {
				$this->sendErrorResponse([
					'message' => 'No section specified for validation.',
				]);
				return;
			}

			// Load settings
			$settings = $this->loadSettings();

			// Get validators and run section-specific validation
			$validationResults = $this->validators->validateSection($settings, $section);

			// Convert ValidationResult objects to arrays
			$newResults = array_map(fn($result) => $result->jsonSerialize(), $validationResults);

			// Load items once for reuse
			$items = call_user_func($this->itemsProvider);

			// Fill in pass for items whose validators were all disabled
			$newResults = $this->fillPassForEmptySection($newResults, $section, $items);

			// Get existing saved results, clear stale section results, then merge
			$existingResults = $this->getSavedResults() ?? [];
			$existingResults = $this->clearSectionResults($existingResults, $section);
			$mergedResults = array_merge($existingResults, $newResults);

			// Aggregate the new section results for JavaScript display
			// Include failures in the response so users can see what needs to be fixed
			$sectionResults = $this->aggregateResultsBySection($newResults, $items);

			// Add timestamp to all results for staleness tracking
			$timestamp = time();
			foreach ($mergedResults as &$result) {
				$result['timestamp'] = $timestamp;
			}
			unset($result);

			// Save all results including failures (failures will be re-validated if stale)
			$this->saveResults($mergedResults);

			// Calculate summary from MERGED results (including failures)
			$allAggregated = $this->aggregateResultsBySection($mergedResults, $items);
			$summary = $this->calculateSummary($allAggregated);

			$this->sendSuccessResponse([
				'results' => $sectionResults,
				'summary' => $summary,
				'section' => $section,
			]);
		} catch (Throwable $e) {
			$this->sendErrorResponse([
				'message' => 'Validation failed: ' . $e->getMessage(),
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
		// Verify nonce
		if (!$this->verifyNonce()) {
			$this->sendErrorResponse([
				'message' => 'Invalid security token. Please refresh the page and try again.',
			]);
			return;
		}

		// Try to get cached results first
		$savedResults = $this->getSavedResults();

		if (empty($savedResults)) {
			// Return pending status for all items
			$aggregatedResults = $this->getPendingStatus();
		} else {
			// Aggregate raw results by section for JavaScript display
			$aggregatedResults = $this->aggregateResultsBySection($savedResults);
		}

		// Calculate summary based on aggregated results
		$summary = $this->calculateSummary($aggregatedResults);

		$this->sendSuccessResponse([
			'results' => $aggregatedResults,
			'summary' => $summary,
		]);
	}

	/**
	 * Get saved validation results
	 *
	 * @return array<string, array>|null
	 */
	public function getSavedResults(): ?array
	{
		$optionKey = $this->getResultsOptionKey();
		$results = get_option($optionKey, null);
		return is_array($results) ? $results : null;
	}

	/**
	 * Verify nonce from request
	 *
	 * @return bool
	 */
	protected function verifyNonce(): bool
	{
		$nonce = sanitize_text_field(wp_unslash($_POST[$this->id . '_nonce'] ?? ''));
		return wp_verify_nonce($nonce, $this->id . '_' . static::NONCE_ACTION) !== false;
	}

	/**
	 * Load settings for current instance
	 *
	 * Merges form values from POST with saved settings to allow
	 * validation of pending changes before save.
	 *
	 * @return mixed[]
	 */
	protected function loadSettings(): array
	{
		$settings = call_user_func($this->settingsLoader);

		if (!is_array($settings)) {
			$settings = [];
		}

		// Merge form values from POST if present (for pre-save validation)
		$settings = $this->mergeFormValues($settings);

		return $settings;
	}

	/**
	 * Merge form field values from POST into settings
	 *
	 * Form fields are named like: {prefix}{field_name}
	 * This extracts those values and merges them with existing settings.
	 *
	 * @param array $settings Existing settings
	 * @return array Settings merged with form values
	 */
	protected function mergeFormValues(array $settings): array
	{
		$prefix = $this->fieldPrefix;

		if (empty($prefix)) {
			return $settings;
		}

		$prefixLength = strlen($prefix);

		// Handle checkbox fields explicitly - browsers don't submit unchecked checkboxes
		$checkboxFields = $this->checkboxFields;

		// Scan POST data: detect form submission and extract values in a single pass
		$formSubmitted = false;
		foreach ($_POST as $key => $value) {
			// Check if this is a settings field for our plugin
			if (strpos($key, $prefix) !== 0) {
				continue;
			}

			$formSubmitted = true;

			// Extract the setting name (remove prefix)
			$settingName = substr($key, $prefixLength);

			// Skip internal fields
			if ($settingName === 'settings' || $settingName === 'nonce') {
				continue;
			}

			// Handle nested array fields (e.g., origin[country], origin[postcode])
			// Parse bracket notation and create nested structure
			$this->parseNestedFieldName($settingName, $value, $settings);
		}

		// If form is submitted, explicitly set missing checkboxes to 'no'
		// Subclasses can override shouldApplyCheckboxDefaults() to skip this
		// (e.g., on partial pages where not all checkbox fields are present)
		if ($formSubmitted && $this->shouldApplyCheckboxDefaults()) {
			foreach ($checkboxFields as $checkboxField) {
				$fullKey = $prefix . $checkboxField;
				if (!isset($_POST[$fullKey])) {
					$settings[$checkboxField] = 'no';
				}
			}
		}

		return $settings;
	}

	/**
	 * Whether to apply default values for missing checkbox fields
	 *
	 * Override in subclasses to skip checkbox defaults on partial pages
	 * where not all checkbox fields are present in the form.
	 *
	 * @return bool
	 */
	protected function shouldApplyCheckboxDefaults(): bool
	{
		return true;
	}

	/**
	 * Sanitize a form value
	 *
	 * @param mixed $value Value to sanitize
	 * @return mixed Sanitized value
	 */
	protected function sanitizeValue($value)
	{
		if (is_array($value)) {
			return array_map([$this, 'sanitizeValue'], $value);
		}

		if (is_string($value)) {
			return sanitize_text_field($value);
		}

		return $value;
	}

	/**
	 * Parse nested field name and set value in settings array
	 *
	 * Handles field names with bracket notation like:
	 * - "origin[country]" -> sets $settings['origin']['country']
	 * - "data[0][key]" -> sets $settings['data'][0]['key']
	 * - "simpleField" -> sets $settings['simpleField']
	 *
	 * @param string              $fieldName Field name possibly containing bracket notation
	 * @param string|array        $value     Value to set
	 * @param array<string, mixed> $settings  Settings array to modify (by reference)
	 * @return string The base field name (before first bracket)
	 */
	protected function parseNestedFieldName(string $fieldName, $value, array &$settings): string
	{
		// Check if field name contains bracket notation for nested arrays
		if (strpos($fieldName, '[') === false) {
			// Simple field - no nesting
			$settings[$fieldName] = $this->sanitizeValue($value);
			return $fieldName;
		}

		// Parse the bracket notation
		// Format: fieldname[key1][key2]... -> $settings['fieldname']['key1']['key2']...
		$parts = $this->parseBracketNotation($fieldName);

		if (empty($parts)) {
			// Fallback to simple assignment if parsing fails
			$settings[$fieldName] = $this->sanitizeValue($value);
			return $fieldName;
		}

		// Build the nested reference and set the value
		$current = &$settings;
		$baseField = $parts[0];

		foreach ($parts as $i => $part) {
			if ($i === 0) {
				// Initialize the base array if not exists
				if (!isset($current[$part]) || !is_array($current[$part])) {
					$current[$part] = [];
				}
				$current = &$current[$part];
			} elseif ($i === count($parts) - 1) {
				// Last part - set the sanitized value
				$current[$part] = $this->sanitizeValue($value);
			} else {
				// Middle parts - ensure array exists
				if (!isset($current[$part]) || !is_array($current[$part])) {
					$current[$part] = [];
				}
				$current = &$current[$part];
			}
		}

		return $baseField;
	}

	/**
	 * Parse bracket notation into array of keys
	 *
	 * Examples:
	 * - "origin[country]" -> ['origin', 'country']
	 * - "data[0][key]" -> ['data', '0', 'key']
	 * - "simple" -> ['simple']
	 *
	 * @param string $fieldName Field name with optional bracket notation
	 * @return array<string> Array of keys
	 */
	protected function parseBracketNotation(string $fieldName): array
	{
		$parts = [];
		$remaining = $fieldName;

		// Extract the base name (before first bracket)
		$bracketPos = strpos($remaining, '[');
		if ($bracketPos === false) {
			return [$fieldName];
		}

		$parts[] = substr($remaining, 0, $bracketPos);
		$remaining = substr($remaining, $bracketPos);

		// Parse each [key] pair
		while (preg_match('/^\[([^\]]+)\](.*)$/', $remaining, $matches)) {
			$parts[] = $matches[1];
			$remaining = $matches[2];
		}

		return $parts;
	}

	/**
	 * Clear cached results for all validators belonging to a section
	 *
	 * When a section is re-validated, validators that are no longer enabled
	 * (because the user fixed the issue) won't produce new results.
	 * Without clearing, their old warning/error results persist in the cache.
	 *
	 * @param array<string, array> $results Existing cached results
	 * @param string               $section Section name to clear
	 * @return array<string, array> Results with section entries removed
	 */
	protected function clearSectionResults(array $results, string $section): array
	{
		foreach ($this->validators->getBySection($section) as $validator) {
			unset($results[$validator->getId()]);
		}

		return $results;
	}

	/**
	 * Aggregate validation results by section
	 *
	 * Multiple validators can share the same section. This method merges their
	 * results so they display together, using the worst status.
	 *
	 * @param array<string, array>      $results Raw validator results keyed by validator ID
	 * @param array<string, array>|null $items   Optional checklist items override
	 * @return array<string, array> Aggregated results keyed by item ID
	 */
	protected function aggregateResultsBySection(array $results, ?array $items = null): array
	{
		if ($items === null) {
			$items = call_user_func($this->itemsProvider);
		}

		// Build a mapping of section type to item ID
		$sectionToItem = [];
		$childItemIds = []; // Track which item IDs are children
		foreach ($items as $itemId => $item) {
			$type = $item['type'] ?? $itemId;
			$sectionToItem[$type] = $itemId;

			// Also map the section derived from tabId so validators whose
			// section matches the tab (e.g. 'displaySettings') are aggregated
			// into the correct item (e.g. 'cart_rates')
			$tabId = $item['tabId'] ?? '';
			if (!empty($tabId)) {
				$sectionFromTab = static::sectionFromTabId($tabId);
				if ($sectionFromTab !== $type) {
					$sectionToItem[$sectionFromTab] = $itemId;
				}
			}

			// Also map children types so child validators can be found
			if (!empty($item['children'])) {
				foreach ($item['children'] as $childId => $child) {
					$childType = $child['type'] ?? $childId;
					$sectionToItem[$childType] = $childId;
					$childItemIds[$childId] = $itemId; // Map child to parent
				}
			}
		}

		// Status priority (higher = worse)
		$statusPriority = static::getStatusPriority();

		$aggregated = [];

		foreach ($results as $validatorId => $result) {
			$section = $result['section'] ?? null;
			$status = $result['status'] ?? ValidationResult::STATUS_PENDING;

			// Find the target item ID - check in order:
			// 1. Exact match with top-level item
			// 2. Exact match with child item (via sectionToItem which now includes children)
			// 3. Section-based match
			$targetItemId = null;
			if (isset($items[$validatorId])) {
				// Validator ID matches top-level item ID directly
				$targetItemId = $validatorId;
			} elseif (isset($sectionToItem[$validatorId])) {
				// Validator ID matches a child item type
				$targetItemId = $sectionToItem[$validatorId];
			} elseif ($section !== null && isset($sectionToItem[$section])) {
				// Match by section type (fallback)
				$targetItemId = $sectionToItem[$section];
			}

			if ($targetItemId === null) {
				continue;
			}

			// Initialize or merge into aggregated result
			if (!isset($aggregated[$targetItemId])) {
				$aggregated[$targetItemId] = $result;
			} else {
				// Merge: use worst status
				$existingPriority = $statusPriority[$aggregated[$targetItemId]['status']] ?? 0;
				$newPriority = $statusPriority[$status] ?? 0;

				if ($newPriority > $existingPriority) {
					// New result has worse status - use it as base but keep merged details
					$existingDetails = $aggregated[$targetItemId]['details'] ?? [];
					$newDetails = $result['details'] ?? [];

					$aggregated[$targetItemId] = $result;

					// Merge details arrays
					if (!empty($existingDetails) || !empty($newDetails)) {
						$aggregated[$targetItemId]['details'] = array_merge(
							is_array($existingDetails) ? $existingDetails : [],
							is_array($newDetails) ? $newDetails : []
						);
					}
				} elseif ($newPriority === $existingPriority && $newPriority > 0) {
					// Same severity level - append details
					$existingDetails = $aggregated[$targetItemId]['details'] ?? [];
					$newDetails = $result['details'] ?? [];

					if (!empty($newDetails)) {
						$aggregated[$targetItemId]['details'] = array_merge(
							is_array($existingDetails) ? $existingDetails : [],
							is_array($newDetails) ? $newDetails : []
						);
					}
				}
				// Lower priority result - skip
			}
		}

		// Aggregate child results into parent items
		foreach ($aggregated as $itemId => $result) {
			if (!isset($childItemIds[$itemId])) {
				continue; // Not a child item
			}

			$parentId = $childItemIds[$itemId];
			$status = $result['status'] ?? ValidationResult::STATUS_PENDING;

			if (!isset($aggregated[$parentId])) {
				// Initialize parent with child's result
				$aggregated[$parentId] = [
					'status' => $status,
					'message' => $result['message'] ?? '',
					'details' => $result['details'] ?? null,
					'section' => $result['section'] ?? null,
				];
			} else {
				// Merge: use worst status
				$existingPriority = $statusPriority[$aggregated[$parentId]['status']] ?? 0;
				$newPriority = $statusPriority[$status] ?? 0;

				if ($newPriority > $existingPriority) {
					// Child has worse status - update parent but keep aggregated details
					$existingDetails = $aggregated[$parentId]['details'] ?? [];
					$newDetails = $result['details'] ?? [];

					$aggregated[$parentId]['status'] = $status;
					$aggregated[$parentId]['message'] = $result['message'] ?? '';

					// Merge details arrays
					if (!empty($existingDetails) || !empty($newDetails)) {
						$aggregated[$parentId]['details'] = array_merge(
							is_array($existingDetails) ? $existingDetails : [],
							is_array($newDetails) ? $newDetails : []
						);
					}
				} elseif ($newPriority === $existingPriority && $newPriority > 0) {
					// Same severity - append details
					$existingDetails = $aggregated[$parentId]['details'] ?? [];
					$newDetails = $result['details'] ?? [];

					if (!empty($newDetails)) {
						$aggregated[$parentId]['details'] = array_merge(
							is_array($existingDetails) ? $existingDetails : [],
							is_array($newDetails) ? $newDetails : []
						);
					}
				}
			}
		}

		return $aggregated;
	}

	/**
	 * Calculate summary from results
	 *
	 * @param array<string, array> $results
	 * @return array{total: int, passed: int, failed: int, warnings: int, info: int}
	 */
	protected function calculateSummary(array $results): array
	{
		$items = call_user_func($this->itemsProvider);

		// Allow subclasses to filter items and results (e.g., hidden tabs)
		$items = $this->filterSummaryItems($items, $results);

		// Filter out child items and advisory items - only count parent non-advisory items in the summary
		$parentItemIds = array_keys(array_filter($items, function ($item) {
			return empty($item['parent']) && empty($item['advisory']);
		}));

		// Total is always the count of ALL parent items, not just those with results
		$totalParentItems = count($parentItemIds);

		$summary = [
			'total' => $totalParentItems,
			'passed' => 0,
			'failed' => 0,
			'warnings' => 0,
			'info' => 0,
		];

		// Status priority for aggregation (higher = worse)
		$statusPriority = static::getStatusPriority();

		// Count items with results
		foreach ($parentItemIds as $itemId) {
			$item = $items[$itemId] ?? [];

			// For parent items with children, aggregate status from children only
			if (!empty($item['children'])) {
				$worstPriority = 0;
				$hasChildResults = false;
				$status = null;

				foreach ($item['children'] as $childId => $child) {
					if (isset($results[$childId])) {
						$hasChildResults = true;
						$childStatus = $results[$childId]['status'] ?? '';
						$childPriority = $statusPriority[$childStatus] ?? 0;
						if ($childPriority > $worstPriority) {
							$worstPriority = $childPriority;
							$status = $childStatus;
						}
					}
				}

				// If no child results, mark as pending (not yet validated)
				if (!$hasChildResults) {
					$status = ValidationResult::STATUS_PENDING;
				}
			} else {
				// Non-parent items: use direct results
				$status = isset($results[$itemId]) ? ($results[$itemId]['status'] ?? '') : null;
			}

			// Default to pending if no results found
			if ($status === null || $status === ValidationResult::STATUS_PENDING) {
				continue;
			}

			switch ($status) {
				case ValidationResult::STATUS_PASS:
				case ValidationResult::STATUS_INFO:
					// Both pass and info count as "configured"
					$summary['passed']++;
					break;
				case ValidationResult::STATUS_FAIL:
					$summary['failed']++;
					break;
				case ValidationResult::STATUS_WARNING:
					$summary['warnings']++;
					break;
				default:
					break;
			}
		}

		return $summary;
	}

	/**
	 * Filter items for summary calculation
	 *
	 * Override in subclasses to exclude items from the summary
	 * (e.g., items belonging to hidden tabs).
	 *
	 * @param array<string, array> $items   Validation items
	 * @param array<string, array> $results Results array (passed by reference for filtering)
	 * @return array<string, array> Filtered items
	 */
	protected function filterSummaryItems(array $items, array &$results): array
	{
		return $items;
	}

	/**
	 * Get pending status for all validators
	 *
	 * @return array<string, array>
	 */
	protected function getPendingStatus(): array
	{
		$settings = $this->loadSettings();
		$results = [];

		foreach ($this->validators->getAll() as $validator) {
			if ($validator->isEnabled($settings)) {
				$results[$validator->getId()] = [
					'status' => ValidationResult::STATUS_PENDING,
					'message' => 'Not tested yet',
					'details' => null,
				];
			}
		}

		return $results;
	}

	/**
	 * Send success response
	 *
	 * @param array $data
	 * @return void
	 */
	protected function sendSuccessResponse(array $data): void
	{
		wp_send_json_success($data);
	}

	/**
	 * Send error response
	 *
	 * @param array $data
	 * @return void
	 */
	protected function sendErrorResponse(array $data): void
	{
		wp_send_json_error($data);
	}

	/**
	 * Save validation results permanently
	 *
	 * Results are stored as a permanent option since they only change
	 * when settings are saved and validation is re-run.
	 *
	 * @param array<string, array> $results
	 * @return void
	 */
	protected function saveResults(array $results): void
	{
		$optionKey = $this->getResultsOptionKey();

		// Explicitly clear the object cache before saving to handle persistent
		// cache (Redis, Memcached, etc.) holding a stale value for an option
		// that no longer exists in the database. Without this, delete_option
		// fails (DB row missing → 0 rows deleted → cache not cleared), and
		// add_option sees the stale cached value and skips the INSERT.
		wp_cache_delete($optionKey, 'options');

		delete_option($optionKey);
		add_option($optionKey, $results, '', false);
	}

	/**
	 * Delete saved validation results
	 *
	 * Used to clear cached results when settings change outside of validation
	 * (e.g., license activation), forcing re-evaluation on next status check.
	 *
	 * @return void
	 */
	protected function deleteResults(): void
	{
		$optionKey = $this->getResultsOptionKey();
		delete_option($optionKey);
	}

	/**
	 * Fill in pass results for items whose section was validated but no validators ran
	 *
	 * When all validators for a section are disabled (isEnabled() returns false),
	 * no results are produced. This leaves the section stuck as "pending" in the UI.
	 * This method adds a synthetic pass result for those items.
	 *
	 * @param array<string, array> $results Current validation results
	 * @param string               $section The section that was validated
	 * @param array<string, array>|null $items   Optional checklist items
	 * @return array<string, array> Results with pass entries for empty sections
	 */
	protected function fillPassForEmptySection(array $results, string $section, ?array $items = null): array
	{
		if ($items === null) {
			$items = call_user_func($this->itemsProvider);
		}

		foreach ($items as $itemId => $item) {
			$itemType = $item['type'] ?? $itemId;
			$itemSection = $item['section'] ?? $itemType;

			// Check if this item maps to the validated section
			// Items can map via: tabId (strip _title), type, or section
			$tabId = $item['tabId'] ?? '';
			$tabSection = !empty($tabId) ? static::sectionFromTabId($tabId) : '';

			if ($itemType !== $section && $itemSection !== $section && $tabSection !== $section) {
				continue;
			}

			// Skip if this item already has a result
			if (isset($results[$itemId])) {
				continue;
			}

			// Add pass result for this item
			$results[$itemId] = [
				'status' => ValidationResult::STATUS_PASS,
				'message' => '',
				'section' => $section,
			];
		}

		return $results;
	}

	/**
	 * Extract section name from a tabId by stripping the '_title' suffix
	 *
	 * @param string $tabId Tab ID (e.g., 'displaySettings_title')
	 * @return string Section name (e.g., 'displaySettings')
	 */
	protected static function sectionFromTabId(string $tabId): string
	{
		return preg_replace('/_title$/', '', $tabId);
	}

	/**
	 * Get option key for storing results
	 *
	 * @return string
	 */
	protected function getResultsOptionKey(): string
	{
		return $this->id . static::RESULTS_OPTION_SUFFIX;
	}
}
