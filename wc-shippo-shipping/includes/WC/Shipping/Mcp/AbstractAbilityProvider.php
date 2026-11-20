<?php

/**
 * Shared registration behaviour for shipping ability providers.
 *
 * Mirrors the Integration + Provider split used by ai-gateway-wp, but carries
 * its own base class: the shipping packages do not depend on php-wp-mcp, and a
 * free package must never require a pro-only one.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp;

use OneTeamSoftware\WC\Shipping\Plugin;
use stdClass;
use Throwable;

defined('ABSPATH') || exit;

abstract class AbstractAbilityProvider
{
	/**
	 * Action words that only read.
	 *
	 * @var array<int, string>
	 */
	public const READ_ACTIONS = [
		'get', 'list', 'search', 'query', 'fetch', 'count', 'preview', 'check',
		'inspect', 'validate', 'track', 'quote', 'download', 'export', 'report',
	];

	/**
	 * Action words that create or change something.
	 *
	 * @var array<int, string>
	 */
	public const WRITE_ACTIONS = [
		'create', 'add', 'update', 'set', 'edit', 'upload', 'import', 'purchase',
		'activate', 'assign', 'apply', 'send', 'submit', 'generate',
	];

	/**
	 * Action words that destroy something or take access away.
	 *
	 * @var array<int, string>
	 */
	public const DELETE_ACTIONS = [
		'delete', 'remove', 'deactivate', 'trash', 'cancel', 'refund', 'revoke',
		'empty', 'clear', 'void',
	];

	/**
	 * The carrier plugin instance this provider serves.
	 */
	protected Plugin $plugin;

	/**
	 * The carrier plugin ID, used to namespace every ability it declares.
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
	 * The abilities this provider declares.
	 *
	 * Each entry is a tuple:
	 * [operation, label, description, handler, input schema, output properties].
	 *
	 * Neither the verb nor the scope is declared. The verb is the action the
	 * operation name states -- refund-label refunds, list-zones lists -- and the
	 * scope is mcp.{domain}.{verb}; both are derived in registerAbilities().
	 * Declaring them separately let them drift, and they did: every label
	 * ability asked for mcp.shipping.*, so granting the money-tier `labels`
	 * scope authorised nothing while an ordinary shipping write bought postage,
	 * and three destructive operations called themselves writes.
	 *
	 * The last element declares the success payload as a JSON Schema property
	 * map; the shared 'error' property is added for every ability. Omit it only
	 * for an ability whose payload genuinely has no fixed shape.
	 *
	 * @return array<int, array<int, mixed>>
	 */
	abstract public function provideAbilityDefinitions(): array;

	/**
	 * Registers every ability this provider declares.
	 *
	 * @return void
	 */
	public function registerAbilities(): void
	{
		foreach ($this->provideAbilityDefinitions() as $definition) {
			[$operation, $label, $description, $handler, $inputSchema] = $definition;
			$outputProperties = $definition[5] ?? [];
			$domain = $this->carrierScopedDomain($this->abilityDomain());
			$verb = $this->abilityVerb($operation);

			wp_register_ability("{$this->pluginId}/{$operation}", [
				'label' => $label,
				'description' => $description,
				'category' => ShippingIntegration::ABILITY_CATEGORY,
				// WP_Ability::execute() validates input against this schema before
				// invoking the handler, so it is the enforcement layer rather than
				// documentation. An ability taking no input declares an object with
				// no properties; passing null would make validate_input() reject any
				// input at all.
				'input_schema' => $inputSchema ?? ['type' => 'object', 'properties' => []],
				// The declared success payload plus the shared 'error' string every
				// handler may return instead, so a client knows both shapes without
				// calling the ability to find out.
				'output_schema' => [
					'type' => 'object',
					'properties' => $outputProperties + [
						'error' => ['type' => 'string', 'description' => 'Present only when the operation failed.'],
					],
				],
				// Handlers return their payload; an unexpected exception becomes the
				// declared 'error' string here rather than in 29 identical catch
				// blocks. Guard clauses inside handlers still return their own,
				// more specific errors.
				'execute_callback' => static function (array $input) use ($handler, $label): array {
					try {
						return $handler($input);
					} catch (Throwable $throwable) {
						return ['error' => sprintf('%s failed.', $label)];
					}
				},
				'permission_callback' => static function (): bool {
					return current_user_can('manage_woocommerce');
				},
				'meta' => [
					// The Abilities API's own vocabulary for privilege, which core
					// sets on its own abilities and any consumer can read without
					// knowing anything about MCP. Left unset, WordPress records
					// null for all three -- "unknown" -- so a gateway other than
					// ours could only guess. Derived from the same verb as the
					// scope, so nothing here can contradict anything else.
					'annotations' => $this->abilityAnnotations($verb),
					'mcp' => [
						'public' => true,
						'domain' => $domain,
						'verb' => $verb,
						'required_scope' => sprintf('mcp.%s.%s', $domain, $verb),
					],
				],
			]);
		}
	}

	/**
	 * Input schema for an ability identified by a single order.
	 *
	 * @return array<string, mixed>
	 */
	protected function orderIdSchema(): array
	{
		return [
			'type' => 'object',
			'properties' => [
				'order_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'The WooCommerce order ID.'],
			],
			'required' => ['order_id'],
		];
	}

	/**
	 * Input schema for an ability addressing one shipment within an order.
	 *
	 * @return array<string, mixed>
	 */
	protected function orderIdShipmentIdSchema(): array
	{
		return [
			'type' => 'object',
			'properties' => [
				'order_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'The WooCommerce order ID.'],
				'shipment_id' => ['type' => 'string', 'minLength' => 1, 'description' => 'The carrier shipment ID.'],
			],
			'required' => ['order_id', 'shipment_id'],
		];
	}

	/**
	 * The vendor the current caller may act as.
	 *
	 * Derived, never accepted as input: a caller must not be able to name someone
	 * else's vendor and buy or refund labels on their account. 0 means "every
	 * vendor", which is correct for a shop manager on a single-vendor store. A
	 * multi-vendor companion subscribes to the filter and narrows it to the
	 * calling user, the same way WCFMPro resolves wcfm_current_vendor_id.
	 *
	 * @return int
	 */
	protected function resolveVendorId(): int
	{
		return (int) apply_filters(sprintf('%s_mcpVendorId', $this->pluginId), 0);
	}

	/**
	 * The Abilities API annotations describing a verb.
	 *
	 * `idempotent` is only claimed for reads, where it is true by definition.
	 * Asserting it for a write would be a guess, and the spec's own null means
	 * "unknown" -- which is the honest answer.
	 *
	 * @param string $verb Derived verb: read, write or delete.
	 * @return array<string, bool|null>
	 */
	protected function abilityAnnotations(string $verb): array
	{
		if ($verb === 'read') {
			return ['readonly' => true, 'destructive' => false, 'idempotent' => true];
		}

		return [
			'readonly' => false,
			'destructive' => $verb === 'delete',
			'idempotent' => null,
		];
	}

	/**
	 * The domain, scoped to this carrier where the resource belongs to it.
	 *
	 * Two carriers register the same resources, and they are not the same
	 * resources: EasyPost labels and Shippo labels are bought on different
	 * accounts with different credentials and different money. Sharing one row
	 * meant an operator could not allow rate quoting on one carrier while
	 * withholding it on the other, and the Permissions screen could not say
	 * which plugin a row belonged to because it belonged to both.
	 *
	 * Every ability this plugin registers takes the prefix, including the product
	 * shipping audit -- which does read WooCommerce's own products. Sharing the
	 * store's `products` row for it was defensible on resource grounds and wrong
	 * in practice: it put this plugin under two category headings at once, so the
	 * Permissions screen showed EasyPost in both Shipping and E-commerce. A
	 * plugin's tools belong in one place.
	 *
	 * @param string $domain Unscoped resource name.
	 * @return string
	 */
	protected function carrierScopedDomain(string $domain): string
	{
		$slug = $this->carrierSlug();

		return $slug === '' ? $domain : $slug . '-' . $domain;
	}

	/**
	 * Short name of this carrier, taken from the plugin id.
	 *
	 * wc-easypost-shipping and wc_shippo_shipping become easypost and shippo:
	 * the parts every carrier plugin shares carry no information, and the scope
	 * strings these end up in are read by people.
	 *
	 * @return string
	 */
	protected function carrierSlug(): string
	{
		$slug = str_replace('_', '-', $this->pluginId);
		$slug = (string) preg_replace('/^wc-/', '', $slug);
		$slug = (string) preg_replace('/-shipping(-pro)?$/', '', $slug);

		return trim($slug, '-');
	}

	/**
	 * The privilege an operation's own name states.
	 *
	 * An ability is named for what it does, so the name is the one description
	 * that cannot fall out of step with the behaviour. Declaring the verb
	 * separately meant it could, and did: remove-shipping-method, refund-label
	 * and deactivate-license all called themselves writes, which left the delete
	 * grant advertised and unreachable -- an operator withholding it prevented
	 * none of them.
	 *
	 * The first recognised word wins and unrecognised ones are treated as
	 * modifiers, so get-order-refunds reads rather than deletes while
	 * batch-delete-variations still deletes.
	 *
	 * @param string $operation Operation name, e.g. 'refund-label'.
	 * @return string
	 */
	protected function abilityVerb(string $operation): string
	{
		foreach (explode('-', strtolower($operation)) as $word) {
			if (in_array($word, self::READ_ACTIONS, true)) {
				return 'read';
			}

			if (in_array($word, self::DELETE_ACTIONS, true)) {
				return 'delete';
			}

			if (in_array($word, self::WRITE_ACTIONS, true)) {
				return 'write';
			}
		}

		// Nothing recognised: claim the higher privilege rather than admit an
		// unknown operation through a narrower grant than it may deserve. The
		// conformance test fails on this, so it should never ship.
		return 'write';
	}

	/**
	 * The MCP domain this provider's abilities belong to.
	 *
	 * A domain is the unit a grant and an OAuth scope are keyed on, so two
	 * abilities share one only when there is no case for granting one and
	 * withholding the other. Every provider states its own: they all defaulted
	 * to a single `shipping` domain, which meant one checkbox authorised editing
	 * settings, changing zones, creating shipments and deactivating the licence
	 * alike. There is deliberately no default now -- a new provider has to say
	 * where its abilities belong rather than silently landing in a catch-all.
	 *
	 * @return string
	 */
	abstract protected function abilityDomain(): string;

	/**
	 * A shipments payload that stays an object once encoded, even when empty.
	 *
	 * Shipments are keyed by shipment id, and the output schemas declare
	 * `object`. PHP cannot tell an empty map from an empty list, so a bare []
	 * encodes as a JSON array and contradicts the declared type — for exactly
	 * the calls where nothing was found, which is the case a caller is most
	 * likely to be parsing defensively.
	 *
	 * @param mixed $shipments Shipments keyed by id, or an empty array.
	 * @return stdClass|array<string, mixed>
	 */
	protected function asShipmentMap($shipments)
	{
		if (is_array($shipments) && $shipments === []) {
			return new stdClass();
		}

		return $shipments;
	}
}
