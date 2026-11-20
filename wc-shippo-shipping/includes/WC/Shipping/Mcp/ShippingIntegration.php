<?php

/**
 * MCP integration for the FREE shipping plugin.
 *
 * Declares no abilities itself: each domain lives in its own provider under
 * Provider/, mirroring the Integration + Provider split used by ai-gateway-wp.
 * Only FREE-package service methods and WC core are used; PRO-only abilities
 * (shipments, labels, tracking, license) live in ShippingIntegrationPro.
 *
 * Instantiated per carrier plugin by Plugin::initMcp(), so each carrier's
 * abilities are namespaced under its own plugin ID (wc-fedex-shipping/...).
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp;

use OneTeamSoftware\WC\Shipping\Mcp\Provider\FeaturesAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\GlossaryAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\OrderRatesAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\ProductsAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\RatesAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\ServicesAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\SettingsAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\StatusAbilityProvider;
use OneTeamSoftware\WC\Shipping\Mcp\Provider\ZonesAbilityProvider;
use OneTeamSoftware\WC\Shipping\Plugin;

defined('ABSPATH') || exit;

class ShippingIntegration
{
	/**
	 * Ability category every shipping ability belongs to.
	 *
	 * @var string
	 */
	public const ABILITY_CATEGORY = 'shipping';

	/**
	 * The carrier plugin instance this integration serves.
	 */
	protected Plugin $plugin;

	/**
	 * The carrier plugin ID.
	 */
	protected string $pluginId;

	/**
	 * @param Plugin $plugin   The carrier plugin instance (fully booted).
	 * @param string $pluginId The carrier plugin ID (e.g. wc-fedex-shipping).
	 */
	public function __construct(Plugin $plugin, string $pluginId)
	{
		$this->plugin = $plugin;
		$this->pluginId = $pluginId;
	}

	/**
	 * Registers every ability this integration provides.
	 *
	 * @return void
	 */
	public function registerAbilities(): void
	{
		foreach ($this->abilityProviders() as $provider) {
			$provider->registerAbilities();
		}
	}

	/**
	 * The domain providers this integration is composed of.
	 *
	 * @return array<int, AbstractAbilityProvider>
	 */
	protected function abilityProviders(): array
	{
		return [
			new SettingsAbilityProvider($this->plugin, $this->pluginId),
			new ZonesAbilityProvider($this->plugin, $this->pluginId),
			new RatesAbilityProvider($this->plugin, $this->pluginId),
			new OrderRatesAbilityProvider($this->plugin, $this->pluginId),
			new StatusAbilityProvider($this->plugin, $this->pluginId),
			new FeaturesAbilityProvider($this->plugin, $this->pluginId),
			new ServicesAbilityProvider($this->plugin, $this->pluginId),
			new GlossaryAbilityProvider($this->plugin, $this->pluginId),
			new ProductsAbilityProvider($this->plugin, $this->pluginId),
		];
	}
}
