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

namespace OneTeamSoftware\WC\Shipping;

use Exception;
use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use WC_Shipping_Method;

abstract class AbstractShippingMethod extends WC_Shipping_Method
{
	/**
	 * constructor
	 *
	 * @param int $instance_id
	 */
	public function __construct(int $instance_id = 0)
	{
		parent::__construct($instance_id);

		add_action('admin_init', [$this, 'display_errors'], 1, 0);
		add_action('admin_notices', [$this, 'displaySuccessMessage']);
	}

	/**
	 * returns current settings merged with instance settings
	 *
	 * @return array
	 */
	// @codingStandardsIgnoreLine
	public function get_settings()
	{
		$settings = $this->settings;
		if (false === empty($this->instance_id)) {
			$settings = array_merge($settings, $this->instance_settings);
		}

		return $settings;
	}

	/**
	 * loads settings from an option
	 *
	 * @return void
	 */
	// @codingStandardsIgnoreLine
	public function init_settings()
	{
		$this->settings = get_option($this->get_option_key(), null);

		// If there are no settings defined, use defaults.
		if (!is_array($this->settings)) {
			$this->settings = $this->getDefaultValues($this->get_form_fields());
		}
	}

	/**
	 * loads instance settings from an option
	 *
	 * @return void
	 */
	// @codingStandardsIgnoreLine
	public function init_instance_settings()
	{
		$this->instance_settings = get_option($this->get_instance_option_key(), null);

		// If there are no settings defined, use defaults.
		if (!is_array($this->instance_settings)) {
			$this->instance_settings = $this->getDefaultValues($this->get_instance_form_fields());
		}
	}

	/**
	 * processes POSTed admin options
	 *
	 * @return boolean
	 */
	// @codingStandardsIgnoreLine
	public function process_admin_options()
	{
		$success = false;

		$values = $this->get_post_data();
		if (is_array($values) && $this->validate($values)) {
			if (empty($this->instance_id)) {
				$this->settings = array_merge($this->settings, $values);

				$values = apply_filters('woocommerce_settings_api_sanitized_fields_' . $this->id, $this->settings);
				if (false === empty($values) && is_array($values)) {
					$this->settings = $values;
					$success = update_option($this->get_option_key(), $this->settings);
				}
			} else {
				$this->instance_settings = array_merge($this->instance_settings, $values);
				$values = apply_filters(
					'woocommerce_shipping_' . HookNames::forMethod($this->id, HookNames::INSTANCE_SETTINGS_VALUES),
					$this->instance_settings,
					$this
				);

				if (false === empty($values) && is_array($values)) {
					$this->instance_settings = $values;
					$success = update_option($this->get_instance_option_key(), $this->instance_settings);
				}
			}
		}

		if (!is_admin() || did_action('admin_init')) {
			$this->display_errors();
		}

		// we want to redirect so that new settings will take place immediately
		if ($success && false === empty($_SERVER['REQUEST_URI'])) {
			// Note: Validation transient is refreshed by AJAX validation before save,
			// so we don't delete it here - the results are already up-to-date
			set_transient(HookNames::forMethod($this->id, HookNames::SETTINGS_SAVED), true, 10);
			wp_redirect(esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])));
			exit;
		}

		return $success;
	}

	/**
	 * returns POSTed data
	 *
	 * @return array
	 */
	// @codingStandardsIgnoreLine
	public function get_post_data()
	{
		$fields = [];

		if (empty($this->instance_id)) {
			$this->init_settings();
			$fields = $this->get_form_fields();
		} else {
			// Check we are processing the correct form for this instance.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- matching WooCommerce core pattern
			if (
				!isset($_REQUEST['instance_id']) ||
				absint(wp_unslash($_REQUEST['instance_id'])) !== absint($this->instance_id)
			) {
				return false;
			}

			$this->init_instance_settings();
			$fields = $this->get_instance_form_fields();
		}

		$data = parent::get_post_data();

		$values = [];
		foreach ($fields as $key => $field) {
			$isEnabled = true;
			if (filter_var($field['custom_attributes']['disabled'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
				$isEnabled = false;
			}

			if ('title' !== $this->get_field_type($field) && $isEnabled) {
				try {
					$value = $this->get_field_value($key, $field, $data);

					$this->setKeyValue($values, $key, $value);
				} catch (Exception $e) {
					$this->add_error($e->getMessage());
				}
			}
		}

		return $values;
	}

	/**
	 * returns field value
	 *
	 * @param string $key
	 * @param array $field
	 * @param array $postData
	 * @return mixed
	 */
	// @codingStandardsIgnoreLine
	public function get_field_value($key, $field, $postData = array())
	{
		$value = $this->getKeyValue($postData, $this->get_field_key($key));

		// Use filter defined for a given field
		if (false === empty($field['filter'])) {
			$filter = $field['filter'];
			$filterOptions = isset($field['filter_options']) ? $field['filter_options'] : [];

			if (empty($value)) {
				if (empty($field['optional']) && $field['type'] !== 'checkbox') {
					$value = false;
				}
			} else {
				$value = filter_var($value, $filter, $filterOptions);
			}

			if ($value === false && false === empty($field['type']) && $field['type'] !== 'checkbox') {
				throw new Exception(wp_kses_post(sprintf('<strong>%s</strong> %s', $field['title'], __('is invalid', $this->id))));
			}

			return $value;
		}

		$type = $this->get_field_type($field);

		$fieldKeyMethodName = 'validate_' . $key . '_field';
		$fieldTypeMethodName = 'validate_' . $type . '_field';
		$fieldKeyFilterName = 'validate_' . $this->id . '_' . $key . '_field';
		$fieldTypeFilterName = 'validate_' . $this->id . '_' . $type . '_field';

		// Look for a validate_FIELDID_field method for special handling
		if (is_callable([$this, $fieldKeyMethodName])) {
			return $this->{$fieldKeyMethodName}($key, $value);
		}

		// Look for a validate_FIELDTYPE_field method
		if (is_callable([$this, $fieldTypeMethodName])) {
			return $this->{$fieldTypeMethodName}($key, $value);
		}

		// Look for validate_FIELDID_field filter
		if (has_filter($fieldKeyFilterName)) {
			return apply_filters($fieldKeyFilterName, $value, $key);
		}

		// Look for validate_FIELDTYPE_field filter
		if (has_filter($fieldTypeFilterName)) {
			return apply_filters($fieldTypeFilterName, $value, $key);
		}

		// Fallback to text
		return $this->validate_text_field($key, $value);
	}

	/**
	 * returns instance option for a given key
	 *
	 * @param string $key
	 * @param mixed $defaultValue
	 * @return mixed
	 */
	// @codingStandardsIgnoreLine
	public function get_instance_option($key, $defaultValue = null)
	{
		if (empty($this->instance_settings)) {
			$this->init_instance_settings();
		}

		$value = $this->getKeyValue($this->instance_settings, $key);

		if (is_null($value) && is_null($defaultValue)) {
			$fields = $this->get_instance_form_fields();
			if (isset($fields[$key])) {
				$value = $this->get_field_default($fields[$key]);
			}
		}
		if (!is_null($defaultValue) && (is_null($value) || $value === '')) {
			$value = $defaultValue;
		}

		return $value;
	}

	/**
	 * returns option for a given key
	 *
	 * @param string $key
	 * @param mixed $defaultValue
	 * @return mixed
	 */
	// @codingStandardsIgnoreLine
	public function get_option($key, $defaultValue = null)
	{
		if ($this->instance_id) {
			$value = $this->get_instance_option($key);

			if (false === is_null($value) && '' !== $value) {
				return $value;
			}
		}

		if (empty($this->settings)) {
			$this->init_settings();
		}

		$value = $this->getKeyValue($this->settings, $key);

		if (is_null($value) && is_null($defaultValue)) {
			$fields = $this->get_form_fields();
			if (isset($fields[$key])) {
				$value = $this->get_field_default($fields[$key]);
			}
		}

		if (!is_null($defaultValue) && (is_null($value) || $value === '')) {
			$value = $defaultValue;
		}

		return $value;
	}

	/**
	 * generates settings form HTML
	 *
	 * @param array $formFields
	 * @param bool $echo
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_settings_html($formFields = array(), $echo = true)
	{
		if (empty($formFields)) {
			$formFields = $this->get_form_fields();
		}

		$html = '';
		foreach ($formFields as $key => $field) {
			$html .= $this->generate_field_html($key, $field);
		}

		if ($echo) {
			// The settings-form HTML is generated entirely by this class from
			// $this->get_form_fields() definitions — trusted admin markup that
			// escaping would destroy (form/input tags are not kses-allowed).
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted generated admin form markup
		}

		return $html;
	}

	/**
	 * generates field HTML
	 *
	 * @param string $key
	 * @param array $field
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_field_html($key, $field = array())
	{
		$field = apply_filters('generate_' . HookNames::forMethod($this->id, HookNames::FIELD_DATA), $field, $key);

		$type = $this->get_field_type($field);
		$value = $this->get_option($key, null);
		if (isset($value)) {
			$field['default'] = $value;
		}

		$methodName = 'generate_' . $type . '_html';

		$html = '';
		if (method_exists($this, $methodName)) {
			$html = $this->{$methodName}($key, $field);
		} else {
			$html = $this->generate_text_html($key, $field);
		}

		$filterName = 'generate_' . $this->id . '_' . $type . '_html';
		if (has_filter($filterName)) {
			$html = apply_filters($filterName, $html, $key, $field);
		}

		return $html;
	}

	/**
	 * returns a field key for a given key
	 *
	 * @param string $key
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function get_field_key($key)
	{
		$fieldKey = $this->plugin_id . $this->id . '_' . $key;
		$fieldKey = apply_filters('get_' . HookNames::forMethod($this->id, HookNames::FIELD_KEY), $fieldKey, $key);

		return $fieldKey;
	}

	/**
	 * Validate number field.
	 *
	 * @param  string      $key   Field key.
	 * @param  string|null $value Posted Value.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function validate_number_field(string $key, ?string $value): string
	{
		if ($value !== null && is_numeric($value)) {
			return wc_format_decimal(trim(stripslashes($value)));
		}

		if (isset($this->form_fields[$key]['default'])) {
			$value = $this->form_fields[$key]['default'];
		} elseif (isset($this->instance_form_fields[$key]['default'])) {
			$value = $this->instance_form_fields[$key]['default'];
		} else {
			$value = '';
		}

		return (string)$value;
	}


	// ----------- NEW METHODS -----------

	/**
	 * displays success message
	 *
	 * @return void
	 */
	public function displaySuccessMessage(): void
	{
		if (false === get_transient(HookNames::forMethod($this->id, HookNames::SETTINGS_SAVED))) {
			return;
		}

		delete_transient(HookNames::forMethod($this->id, HookNames::SETTINGS_SAVED));

		echo '<div class="oneteamsoftware notice notice-success">';
		echo '<p><strong>' . esc_html(__('Your settings have been saved.', $this->id)) . '</strong></p>';
		echo '</div>';
	}

	/**
	 * Returns default values for a given array of fields
	 *
	 * @param array $fields
	 * @return array
	 */
	protected function getDefaultValues(?array $fields): array
	{
		$values = [];
		if (is_array($fields)) {
			foreach ($fields as $key => $field) {
				if (isset($field['default'])) {
					$this->setKeyValue($values, $key, $field['default']);
				}
			}
		}

		return $values;
	}

	/**
	 * it can be overwritten in the child class to do additional validation of the new options
	 *
	 * @param array $values to validate
	 * @return boolean returns true when validation has passed
	 */
	protected function validate(array $values): bool
	{
		return true;
	}

	/**
	 * Sets a value for a given key to an array of values
	 *
	 * @param array $values
	 * @param string $key
	 * @param mixed $value
	 * @return void
	 */
	protected function setKeyValue(array &$values, string $key, $value): void
	{
		$keyParts = explode('[', $key);
		// @codingStandardsIgnoreLine
		$option = &$values;

		for ($idx = 0; $idx < count($keyParts); ++$idx) {
			$keyPart = trim($keyParts[$idx], ']');
			$option = &$option[$keyPart];
		}

		$option = $value;
	}

	/**
	 * Returns value for a given key from an array of values
	 *
	 * @param array $values
	 * @param string $key
	 * @return mixed value found
	 */
	protected function getKeyValue(array $values, string $key)
	{
		if (empty($values) || empty($key)) {
			return null;
		}

		$keyParts = explode('[', $key);
		$option = &$values;

		for ($idx = 0; !is_null($option) && $idx < count($keyParts); ++$idx) {
			$keyPart = trim($keyParts[$idx], ']');

			if (isset($option[$keyPart])) {
				$option = &$option[$keyPart];
			} else {
				$option = null;
			}
		}

		return $option;
	}

	/**
	 * Get HTML for descriptions.
	 *
	 * @param  array $data Data for the description.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function get_description_html( $data ) {
		if (true === $data['desc_tip']) {
			$description = '';
		} elseif (!empty($data['desc_tip'])) {
			$description = $data['description'];
		} elseif (!empty($data['description'])) {
			$description = $data['description'];
		} else {
			$description = '';
		}

		return $description ? '<p class="description">' . wp_kses_post($description) . '</p>' . "\n" : '';
	}

	/**
	 * Get HTML for tooltips.
	 *
	 * @param  array $data Data for the tooltip.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function get_tooltip_html( $data ) {
		if (true === $data['desc_tip']) {
			$tip = $data['description'];
		} elseif (!empty($data['desc_tip'])) {
			$tip = $data['desc_tip'];
		} else {
			$tip = '';
		}

		return $tip ? wc_help_tip($tip, true) : '';
	}

	/**
	 * Get custom attributes.
	 *
	 * @param  array $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function get_custom_attribute_html( $data ) {
		$custom_attributes = [];

		if (!empty($data['custom_attributes']) && is_array($data['custom_attributes'])) {
			foreach ($data['custom_attributes'] as $attribute => $attribute_value) {
				$custom_attributes[] = esc_attr($attribute) . '="' . esc_attr($attribute_value) . '"';
			}
		}

		return implode(' ', $custom_attributes);
	}

	/**
	 * Generate Text Input HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @since  1.0.0
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_text_html($key, $data)
	{
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<input class="input-text regular-input <?php echo esc_attr($data['class']); ?>" type="<?php echo esc_attr($data['type']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?> />
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}

	/**
	 * Generate Password Input HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_password_html($key, $data)
	{
		$data['type'] = 'password';
		$data['custom_attributes'] = array_merge($data['custom_attributes'] ?? [], ['autocomplete' => 'off']);
		return $this->generate_text_html($key, $data);
	}

	/**
	 * Generate Color Picker Input HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_color_html($key, $data)
	{
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<span class="colorpickpreview" style="background:<?php echo esc_attr($value); ?>;">&nbsp;</span>
					<input class="colorpick <?php echo esc_attr($data['class']); ?>" type="text" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?> />
					<div id="colorPickerDiv_<?php echo esc_attr($field_key); ?>" class="colorpickdiv" style="z-index: 100; background: #eee; border: 1px solid #ccc; position: absolute; display: none;"></div>
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd
		return ob_get_clean();
	}

	/**
	 * Generate Textarea HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_textarea_html($key, $data)
	{
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<textarea rows="3" cols="20" class="input-text wide-input <?php echo esc_attr($data['class']); ?>" type="<?php echo esc_attr($data['type']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?>><?php echo esc_textarea($value); ?></textarea>
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}

	/**
	 * Generate Checkbox HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_checkbox_html($key, $data)
	{
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'label' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		$checked = filter_var($value, FILTER_VALIDATE_BOOLEAN);

		if (!$data['label']) {
			$data['label'] = $data['title'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<label for="<?php echo esc_attr($field_key); ?>">
						<input <?php disabled($data['disabled'], true); ?> class="<?php echo esc_attr($data['class']); ?>" type="checkbox" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="1" <?php checked($checked); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?> /> <?php echo wp_kses_post($data['label']); ?></label><br/>
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}

	/**
	 * Generate Select HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_select_html($key, $data)
	{
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
			'options' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<select class="select <?php echo esc_attr($data['class']); ?>" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?>>
						<?php foreach ((array) $data['options'] as $option_key => $option_value) : ?>
							<?php if (is_array($option_value)) : ?>
								<optgroup label="<?php echo esc_attr($option_key); ?>">
									<?php foreach ($option_value as $option_key_inner => $option_value_inner) : ?>
										<option value="<?php echo esc_attr($option_key_inner); ?>" <?php selected((string) $option_key_inner, esc_attr($value)); ?>><?php echo esc_html($option_value_inner); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php else : ?>
								<option value="<?php echo esc_attr($option_key); ?>" <?php selected((string) $option_key, esc_attr($value)); ?>><?php echo esc_html($option_value); ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}

	/**
	 * Generate Multiselect HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_multiselect_html($key, $data)
	{
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
			'select_buttons' => false,
			'options' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = (array) $this->get_option($key, []);
		if (empty($value) && isset($data['default'])) {
			$value = (array) $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<select multiple="multiple" class="multiselect <?php echo esc_attr($data['class']); ?>" name="<?php echo esc_attr($field_key); ?>[]" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?>>
						<?php foreach ((array) $data['options'] as $option_key => $option_value) : ?>
							<?php if (is_array($option_value)) : ?>
								<optgroup label="<?php echo esc_attr($option_key); ?>">
									<?php foreach ($option_value as $option_key_inner => $option_value_inner) : ?>
										<option value="<?php echo esc_attr($option_key_inner); ?>" <?php selected(in_array((string) $option_key_inner, $value, true), true); ?>><?php echo esc_html($option_value_inner); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php else : ?>
								<option value="<?php echo esc_attr($option_key); ?>" <?php selected(in_array((string) $option_key, $value, true), true); ?>><?php echo esc_html($option_value); ?></option>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
					<?php if ($data['select_buttons']) : ?>
						<br/><a class="select_all button" href="#"><?php _e('Select all', 'woocommerce'); ?></a> <a class="select_none button" href="#"><?php _e('Select none', 'woocommerce'); ?></a>
					<?php endif; ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}


	/**
	 * Generate Price Input HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @since  1.0.0
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_price_html( $key, $data ) {
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<input class="wc_input_price input-text regular-input <?php echo esc_attr($data['class']); ?>" type="text" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr(wc_format_localized_price($value)); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?> />
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}

	/**
	 * Generate Decimal Input HTML.
	 *
	 * @param string $key Field key.
	 * @param array  $data Field data.
	 * @since  1.0.0
	 * @return string
	 */
	// @codingStandardsIgnoreLine
	public function generate_decimal_html( $key, $data ) {
		$field_key = $this->get_field_key($key);
		$defaults = [
			'title' => '',
			'disabled' => false,
			'class' => '',
			'css' => '',
			'placeholder' => '',
			'type' => 'text',
			'desc_tip' => false,
			'description' => '',
			'custom_attributes' => [],
		];

		$data = wp_parse_args($data, $defaults);
		$value = $this->get_option($key);
		if (empty($value) && isset($data['default'])) {
			$value = $data['default'];
		}

		ob_start();
		// @codingStandardsIgnoreStart
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?> <?php echo $this->get_tooltip_html($data); // WPCS: XSS ok. ?></label>
			</th>
			<td class="forminp">
				<fieldset>
					<legend class="screen-reader-text"><span><?php echo wp_kses_post($data['title']); ?></span></legend>
					<input class="wc_input_decimal input-text regular-input <?php echo esc_attr($data['class']); ?>" type="text" name="<?php echo esc_attr($field_key); ?>" id="<?php echo esc_attr($field_key); ?>" style="<?php echo esc_attr($data['css']); ?>" value="<?php echo esc_attr(wc_format_localized_decimal($value)); ?>" placeholder="<?php echo esc_attr($data['placeholder']); ?>" <?php disabled($data['disabled'], true); ?> <?php echo $this->get_custom_attribute_html($data); // WPCS: XSS ok. ?> />
					<?php echo $this->get_description_html($data); // WPCS: XSS ok. ?>
				</fieldset>
			</td>
		</tr>
		<?php
		// @codingStandardsIgnoreEnd

		return ob_get_clean();
	}
}
