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

use OneTeamSoftware\WC\Shipping\Configuration\StaticSettingsManagerInterface;
use OneTeamSoftware\WC\Shipping\Helper\CredentialFieldsHelper;

class StaticSettingsHooks
{
	private string $id;

	private StaticSettingsManagerInterface $staticSettingsManager;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param StaticSettingsManagerInterface $staticSettingsManager
	 */
	public function __construct(string $id, StaticSettingsManagerInterface $staticSettingsManager)
	{
		$this->id = $id;
		$this->staticSettingsManager = $staticSettingsManager;
	}

	/**
	 * registers hooks required for static settings to work
	 *
	 * @return void
	 */
	public function register(): void
	{
		add_filter(
			HookNames::forMethod($this->id, HookNames::INIT_FORM_FIELDS),
			[$this, 'applyToFormFields'],
			PHP_INT_MAX
		);
		add_filter(
			HookNames::forMethod($this->id, HookNames::INIT_INSTANCE_FORM_FIELDS),
			[$this, 'applyToFormFields'],
			PHP_INT_MAX
		);
		add_filter(
			'woocommerce_settings_api_sanitized_fields_' . $this->id,
			[$this, 'stripBeforeSave']
		);
		add_filter(
			HookNames::forMethod($this->id, HookNames::BEFORE_SETTINGS_SAVE),
			[$this, 'stripFromAjaxSave'],
			10,
			2
		);
		add_filter(
			HookNames::forMethod($this->id, HookNames::LOAD_CHECKLIST_SETTINGS),
			[$this, 'mergeStaticSettings']
		);
	}

	/**
	 * Merge static configuration into settings loaded for checklist validation.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public function mergeStaticSettings(array $settings): array
	{
		return $this->staticSettingsManager->mergeWithStaticSettings($settings);
	}

	/**
	 * Apply static-settings visibility and locking rules to settings form fields.
	 *
	 * Mode 1 (_HIDE_SETTINGS): Replace form with notice.
	 * Mode 2 (_DISABLE_SETTINGS): Hide credentials, disable all fields.
	 * Mode 3 (per-field): Hide static credentials, disable static non-credential fields.
	 *
	 * @param array<string, array<string, mixed>> $formFields
	 * @return array<string, array<string, mixed>>
	 */
	public function applyToFormFields(array $formFields): array
	{
		if ($this->hasStaticFlag(StaticSettingsManagerInterface::FLAG_HIDE_SETTINGS)) {
			return [
				'external_config_notice' => [
					'type' => 'title',
					'title' => __('Settings Managed Externally', $this->id),
					'description' => __(
						'This plugin is fully managed via wp-config.php. Settings cannot be viewed or changed here.',
						$this->id
					),
				],
			];
		}

		$hasStaticFields = false;

		foreach ($formFields as $key => $field) {
			if ($this->shouldHideField($key, $field)) {
				unset($formFields[$key]);
				$hasStaticFields = true;
				continue;
			}

			if ($this->hasStaticValueFor($key)) {
				$hasStaticFields = true;
			}
		}

		$formFields = $this->removeEmptySections($formFields);

		if ($this->hasStaticFlag(StaticSettingsManagerInterface::FLAG_DISABLE_SETTINGS)) {
			$formFields = [
				'external_config_notice' => [
					'type' => 'title',
					'title' => __('All Settings Locked', $this->id),
					'description' => __(
						'All settings are managed via wp-config.php. This plugin\'s configuration is locked and cannot be changed here.',
						$this->id
					),
				],
			] + $formFields;

			foreach ($formFields as &$formField) {
				if (($formField['type'] ?? '') !== 'title') {
					$formField['custom_attributes']['disabled'] = 'yes';
				}
			}
			unset($formField);

			return $formFields;
		}

		if (!$hasStaticFields) {
			return $formFields;
		}

		$formFields = [
			'external_config_notice' => [
				'type' => 'title',
				'title' => __('Some Settings Managed Externally', $this->id),
				'description' => __(
					'Some settings are configured via wp-config.php and are shown as read-only.',
					$this->id
				),
			],
		] + $formFields;

		foreach ($formFields as $key => &$formField) {
			if ($this->hasStaticValueFor($key)) {
				$formField['custom_attributes']['disabled'] = 'yes';
				$formField['description'] = ($formField['description'] ?? '')
					. ' ' . __('This setting is configured via wp-config.php and cannot be changed here.', $this->id);
			}
		}
		unset($formField);

		return $formFields;
	}

	/**
	 * Remove static values from admin-options saves before persistence.
	 *
	 * Returns empty array when settings are fully disabled (blocks save).
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public function stripBeforeSave(array $settings): array
	{
		if ($this->hasStaticFlag(StaticSettingsManagerInterface::FLAG_DISABLE_SETTINGS)) {
			return [];
		}

		return $this->stripStaticSettings($settings);
	}

	/**
	 * Remove static values from AJAX settings saves before persistence.
	 *
	 * Returns $existingSettings unchanged when settings are fully disabled (blocks save).
	 *
	 * @param array<string, mixed> $settings
	 * @param array<string, mixed> $existingSettings
	 * @return array<string, mixed>
	 */
	public function stripFromAjaxSave(array $settings, array $existingSettings): array
	{
		if ($this->hasStaticFlag(StaticSettingsManagerInterface::FLAG_DISABLE_SETTINGS)) {
			return $existingSettings;
		}

		return $this->stripStaticSettings($settings);
	}

	/**
	 * Remove title fields whose section has no visible fields after filtering.
	 *
	 * @param array<string, array<string, mixed>> $formFields
	 * @return array<string, array<string, mixed>>
	 */
	protected function removeEmptySections(array $formFields): array
	{
		$fieldKeys = array_keys($formFields);
		$fieldCount = count($fieldKeys);

		for ($index = 0; $index < $fieldCount; $index++) {
			$titleKey = $fieldKeys[$index];
			$field = $formFields[$titleKey];
			if (($field['type'] ?? '') !== 'title') {
				continue;
			}

			if (!$this->titleHasContent($fieldKeys, $formFields, $index)) {
				unset($formFields[$titleKey]);
			}
		}

		return $formFields;
	}

	/**
	 * Check whether a form title field is a top-level tab marker.
	 *
	 * @param array<string, mixed> $field
	 * @return bool
	 */
	private function isTabTitleField(array $field): bool
	{
		if (($field['type'] ?? '') !== 'title') {
			return false;
		}

		$class = $field['class'] ?? '';
		if (!is_string($class) || $class === '') {
			return false;
		}

		$classes = preg_split('/\s+/', trim($class));
		return is_array($classes) && in_array('tab', $classes, true);
	}

	/**
	 * Check whether a title field still owns visible content in its section.
	 *
	 * @param string[] $fieldKeys
	 * @param array<string, array<string, mixed>> $formFields
	 * @param int $index
	 * @return bool
	 */
	private function titleHasContent(array $fieldKeys, array $formFields, int $index): bool
	{
		$fieldCount = count($fieldKeys);
		$titleField = $formFields[$fieldKeys[$index]];
		$titleLevel = $this->isTabTitleField($titleField) ? 0 : 1;

		if ($this->titleHasOwnContent($titleField)) {
			return true;
		}

		for ($nextIndex = $index + 1; $nextIndex < $fieldCount; $nextIndex++) {
			$nextField = $formFields[$fieldKeys[$nextIndex]];

			if (($nextField['type'] ?? '') !== 'title') {
				return true;
			}

			$nextLevel = $this->isTabTitleField($nextField) ? 0 : 1;
			if ($nextLevel <= $titleLevel) {
				return false;
			}

			if ($this->titleHasContent($fieldKeys, $formFields, $nextIndex)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check whether a title field has its own visible description content.
	 *
	 * @param array<string, mixed> $field
	 * @return bool
	 */
	private function titleHasOwnContent(array $field): bool
	{
		$description = $field['description'] ?? '';
		if (!is_string($description)) {
			return false;
		}

		return trim(strip_tags($description)) !== '';
	}

	/**
	 * Recursively remove statically managed values from nested settings arrays.
	 *
	 * @param array<string, mixed> $settings
	 * @param string $pathPrefix
	 * @return array<string, mixed>
	 */
	private function stripStaticSettings(array $settings, string $pathPrefix = ''): array
	{
		foreach (array_keys($settings) as $key) {
			$path = $pathPrefix === '' ? (string) $key : $pathPrefix . '[' . $key . ']';

			if (is_array($settings[$key])) {
				$childSettings = $settings[$key];
				$settings[$key] = $this->stripStaticSettings($childSettings, $path);
				if ($settings[$key] === [] && $this->arrayContainsStaticValues($childSettings, $path)) {
					unset($settings[$key]);
				}
				continue;
			}

			if ($this->hasStaticValueFor($path)) {
				unset($settings[$key]);
			}
		}

		return $settings;
	}

	/**
	 * Check whether a field should be hidden instead of merely disabled.
	 *
	 * @param string $key
	 * @param array<string, mixed> $fieldDef
	 * @return bool
	 */
	private function shouldHideField(string $key, array $fieldDef): bool
	{
		if ($key === 'licenseKey' && $this->hasStaticValueFor('licenseKey')) {
			return true;
		}

		return CredentialFieldsHelper::isCredentialField($fieldDef) && $this->hasStaticValueFor($key);
	}

	/**
	 * Check whether a settings path is managed by static configuration.
	 *
	 * @param string $path
	 * @return bool
	 */
	private function hasStaticValueFor(string $path): bool
	{
		return $this->staticSettingsManager->hasStaticValueFor($path);
	}

	/**
	 * Check whether a static control flag is enabled.
	 *
	 * @param string $flag
	 * @return bool
	 */
	private function hasStaticFlag(string $flag): bool
	{
		return $this->staticSettingsManager->hasStaticFlag($flag);
	}

	/**
	 * Check whether a nested settings array contains any statically managed path.
	 *
	 * @param array<string, mixed> $settings
	 * @param string $pathPrefix
	 * @return bool
	 */
	private function arrayContainsStaticValues(array $settings, string $pathPrefix): bool
	{
		foreach (array_keys($settings) as $key) {
			$path = $pathPrefix . '[' . $key . ']';
			if ($this->hasStaticValueFor($path)) {
				return true;
			}

			if (is_array($settings[$key]) && $this->arrayContainsStaticValues($settings[$key], $path)) {
				return true;
			}
		}

		return false;
	}
}
