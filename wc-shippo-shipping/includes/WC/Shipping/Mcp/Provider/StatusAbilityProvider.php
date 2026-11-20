<?php

/**
 * Plugin status abilities: health and configuration checks.
 *
 * Mirrors the CLI status and validate commands.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use OneTeamSoftware\WC\Shipping\Service\StatusService;

defined('ABSPATH') || exit;

final class StatusAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-plugin-status',
				__('Get plugin status', 'php-wc-shipping'),
				'System diagnostics: plugin version, carrier name, sandbox/debug/cache flags, origin, instances, multivendor.',
				[$this, 'handleGetStatus'],
				null,
				[
					'status' => ['type' => 'object', 'description' => 'Diagnostic field => value map.'],
				],
			],
			[
				'get-config-validation',
				__('Check carrier status', 'php-wc-shipping'),
				'Check whether the carrier is usable: adapter loaded, credentials configured, ship-from address complete, services enabled.',
				[$this, 'handleValidateConfig'],
				null,
				[
					'valid' => [
						'type' => 'boolean',
						// phpcs:ignore Generic.Files.LineLength.TooLong -- single user-facing sentence
						'description' => 'True only when the carrier can actually be used: credentials configured, ship-from address complete, services enabled.',
					],
					'carriers' => ['type' => 'object', 'description' => 'Known carriers.'],
					'problems' => [
						'type' => 'array',
						'description' => 'Why the carrier is unusable; absent when valid is true.',
					],
					'services' => ['type' => 'object', 'description' => 'Known services.'],
				],
			],
		];
	}

	/**
	 * Returns the same system diagnostics the CLI `status` command emits.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleGetStatus(array $input): array
	{
		$service = new StatusService($this->plugin);

		return ['status' => $service->collectStatusData($this->plugin->getSettings())];
	}

	/**
	 * Checks whether the carrier is configured well enough to be used.
	 *
	 * The licence is deliberately NOT part of this check. isActivated()
	 * reports the PRO licence, and the free tier has none, so asking for it
	 * made every free install answer valid: false with "License is not
	 * active." even when the carrier was fully configured and could quote.
	 * The licence state belongs to the PRO get-license ability.
	 *
	 * What this checks is what the free tier can honestly judge: the carrier
	 * has credentials, the store has a complete ship-from address, and there
	 * is a service to sell. A carrier with no API key whatsoever answering
	 * valid: true is the failure this check exists to prevent, and that half
	 * of it stays.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleValidateConfig(array $input): array
	{
		$adapter = $this->plugin->getAdapter();

		if ($adapter === null) {
			return ['valid' => false, 'error' => 'No carrier adapter loaded.'];
		}

		// AdapterInterface has no getCarriers()/getServices(); both live on the
		// types collection and are exposed through the plugin's hooks. Note that
		// both are static catalogues shipped by the adapter -- EasyPost lists 88
		// carriers and 830 services with no credentials at all -- so neither can
		// be used to judge whether the carrier account works.
		$carriers = apply_filters(HookNames::forMethod($this->pluginId, HookNames::GET_CARRIERS), []);
		$services = apply_filters(HookNames::forMethod($this->pluginId, HookNames::GET_SERVICES), []);

		$problems = [];

		if (!$this->hasCarrierCredentials()) {
			$problems[] = 'No carrier API credentials are configured; set the carrier API key or token.';
		}

		if (!$this->hasCompleteOriginAddress()) {
			$problems[] = 'The ship-from address is incomplete; set the origin address, city, country and postcode.';
		}

		if (!$this->hasEnabledServices()) {
			$problems[] = 'No shipping services are enabled; enable at least one carrier service.';
		}

		$result = [
			'valid' => $problems === [],
			'carriers' => $carriers,
			'services' => $services,
		];

		if ($problems !== []) {
			$result['problems'] = $problems;
		}

		return $result;
	}

	/**
	 * How the plugin is set up, and whether that setup works -- reading a
	 * configuration's health is reading the configuration. Prefixed because
	 * `settings` is WordPress core's row, and shipping's configuration must not
	 * be reachable through a grant meant for the site's.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'settings';
	}

	/**
	 * Whether any carrier API credential is actually set.
	 *
	 * Carriers name the field differently -- Shippo stores testApiToken and
	 * liveApiToken, EasyPost testApiKey and apiKey -- so the settings are
	 * matched by shape rather than by a hard-coded list, which would silently
	 * miss the next carrier. The licence key is deliberately excluded: it
	 * governs PRO features, not the carrier account.
	 *
	 * This proves a credential exists, not that the carrier accepts it. A wrong
	 * key still reports valid; catching that needs a live call, which this
	 * read-only check deliberately does not make.
	 *
	 * @return bool
	 */
	private function hasCarrierCredentials(): bool
	{
		foreach ($this->plugin->getSettings() as $key => $value) {
			if (!is_string($value) || $value === '') {
				continue;
			}

			if (stripos((string) $key, 'license') !== false) {
				continue;
			}

			if (preg_match('/(api[_-]?key|api[_-]?token|token|secret)$/i', (string) $key) === 1) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the ship-from address is complete enough to ship from.
	 *
	 * The same four fields the settings service insists on before it accepts
	 * an origin (address, city, country, postcode), because that is this
	 * package's own definition of a complete origin: a carrier cannot quote
	 * a shipment the store has not said where it comes from.
	 *
	 * @return bool
	 */
	private function hasCompleteOriginAddress(): bool
	{
		$settings = $this->plugin->getSettings();
		$origin = $settings['origin'] ?? [];

		if (!is_array($origin)) {
			return false;
		}

		foreach (['address', 'city', 'country', 'postcode'] as $field) {
			if (empty($origin[$field])) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether the store has a shipping service to offer.
	 *
	 * The store offers every carrier service unless it turned that off with
	 * enableServices; a store that turned it off without enabling any service
	 * of its own has nothing to show at checkout, which is the failure the
	 * setting's own warning talks about.
	 *
	 * @return bool
	 */
	private function hasEnabledServices(): bool
	{
		$settings = $this->plugin->getSettings();

		if (($settings['enableServices'] ?? 'yes') !== 'no') {
			return true;
		}

		foreach ((array) ($settings['services'] ?? []) as $service) {
			if (!is_array($service)) {
				continue;
			}

			if (filter_var($service['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
				return true;
			}
		}

		return false;
	}
}
