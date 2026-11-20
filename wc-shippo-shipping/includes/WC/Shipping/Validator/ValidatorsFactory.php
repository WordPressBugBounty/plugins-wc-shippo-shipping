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

namespace OneTeamSoftware\WC\Shipping\Validator;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Validator\Adjustments\ParcelAdjustmentsValidator;
use OneTeamSoftware\WC\Shipping\Validator\Adjustments\RateAdjustmentsValidator;
use OneTeamSoftware\WC\Shipping\Validator\Advanced\CacheSettingsValidator;
use OneTeamSoftware\WC\Shipping\Validator\Advanced\DebugModeValidator;
use OneTeamSoftware\WC\Shipping\Validator\Advanced\TimeoutSettingsValidator;
use OneTeamSoftware\WC\Shipping\Validator\Automation\AutomationSettingsValidator;
use OneTeamSoftware\WC\Shipping\Validator\Boxes\ProductsValidator;
use OneTeamSoftware\WC\Shipping\Validator\CartRates\CartRatesValidator;
use OneTeamSoftware\WC\Shipping\Validator\CartRates\SellerAddressCompatibilityValidator;
use OneTeamSoftware\WC\Shipping\Validator\CartRates\ShippingZonesValidator;
use OneTeamSoftware\WC\Shipping\Validator\Integration\ApiCredentialsValidator;
use OneTeamSoftware\WC\Shipping\Validator\Integration\SandboxModeValidator;
use OneTeamSoftware\WC\Shipping\Validator\Manufacturer\ManufacturerInfoValidator;
use OneTeamSoftware\WC\Shipping\Validator\Origin\OriginAddressValidator;
use OneTeamSoftware\WC\Shipping\Validator\ReturnAddress\ReturnAddressValidator;
use OneTeamSoftware\WC\Shipping\Validator\ShipmentDefaults\ShipmentDefaultsValidator;
use OneTeamSoftware\WP\FormSectionValidator\Validators;

/**
 * Factory for creating and configuring validators
 *
 * Provides a central place for registering all validators
 * that can be used by both settings validation and setup validation.
 * Can be extended by PRO version to add additional validators.
 */
class ValidatorsFactory
{
	protected Plugin $plugin;

	/**
	 * Constructor
	 *
	 * @param Plugin $plugin
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
	}

	/**
	 * Create validators registry with all validators registered
	 *
	 * @return Validators
	 */
	public function createValidators(): Validators
	{
		$validators = new Validators();

		$this->addCoreValidators($validators);
		$this->addAdvisoryValidators($validators);

		// Allow extensions to add custom validators
		$validators = apply_filters('wc_shipping_validators', $validators, $this->plugin);

		return $validators;
	}

	/**
	 * Create validators registry for save-time validation only
	 *
	 * Returns validators relevant for blocking saves (excludes info-only validators)
	 *
	 * @return Validators
	 */
	public function createValidatorsForSave(): Validators
	{
		$validators = new Validators();

		$this->addCoreValidators($validators);
		$this->addSaveValidators($validators);
		$this->addAdvisorySaveValidators($validators);

		// Allow extensions to add custom validators
		$validators = apply_filters('wc_shipping_validators_save', $validators, $this->plugin);

		return $validators;
	}

	/**
	 * Create validators registry for setup validation display
	 *
	 * Returns all validators for comprehensive status display
	 *
	 * @return Validators
	 */
	public function createValidatorsForSetupValidation(): Validators
	{
		return $this->createValidators();
	}

	/**
	 * Add core validators (always registered)
	 *
	 * @param Validators $validators
	 * @return void
	 */
	protected function addCoreValidators(Validators $validators): void
	{
		$validators->add(new ApiCredentialsValidator($this->plugin));

		$adapter = $this->plugin->getAdapter();
		if ($adapter !== null && $adapter->getFeatures()->hasOriginFeature()) {
			$validators->add(new OriginAddressValidator($this->plugin));
		}

		if ($adapter !== null && $adapter->getFeatures()->hasReturnAddressFeature()) {
			$validators->add(new ReturnAddressValidator($this->plugin));
		}
	}

	/**
	 * Add advisory validators (only show when issues detected)
	 *
	 * @param Validators $validators
	 * @return void
	 */
	protected function addAdvisoryValidators(Validators $validators): void
	{
		$validators->add(new ShipmentDefaultsValidator($this->plugin));
		$validators->add(new ManufacturerInfoValidator($this->plugin));
		$validators->add(new CacheSettingsValidator($this->plugin));
		$validators->add(new DebugModeValidator($this->plugin));
		$validators->add(new SandboxModeValidator($this->plugin));
		$validators->add(new TimeoutSettingsValidator($this->plugin));
		$validators->add(new RateAdjustmentsValidator($this->plugin));
		$validators->add(new ParcelAdjustmentsValidator($this->plugin));
		$validators->add(new CartRatesValidator($this->plugin));
		$validators->add(new ShippingZonesValidator($this->plugin));
		$validators->add(new SellerAddressCompatibilityValidator($this->plugin));
		$validators->add(new ProductsValidator($this->plugin));
		$validators->add(new AutomationSettingsValidator($this->plugin));
	}

	/**
	 * Add validators that block saves on failure
	 *
	 * @param Validators $validators
	 * @return void
	 */
	protected function addSaveValidators(Validators $validators): void
	{
		$validators->add(new CartRatesValidator($this->plugin));
		$validators->add(new ShippingZonesValidator($this->plugin));
		$validators->add(new SellerAddressCompatibilityValidator($this->plugin));
	}

	/**
	 * Add advisory validators for save (warnings only, don't block saves)
	 *
	 * @param Validators $validators
	 * @return void
	 */
	protected function addAdvisorySaveValidators(Validators $validators): void
	{
		$validators->add(new CacheSettingsValidator($this->plugin));
		$validators->add(new DebugModeValidator($this->plugin));
		$validators->add(new SandboxModeValidator($this->plugin));
		$validators->add(new TimeoutSettingsValidator($this->plugin));
		$validators->add(new RateAdjustmentsValidator($this->plugin));
		$validators->add(new ParcelAdjustmentsValidator($this->plugin));
		$validators->add(new AutomationSettingsValidator($this->plugin));
	}
}
