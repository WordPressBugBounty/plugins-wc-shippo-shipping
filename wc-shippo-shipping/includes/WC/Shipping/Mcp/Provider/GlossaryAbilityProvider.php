<?php

/**
 * Carrier glossary abilities.
 *
 * Mirrors the CLI glossary command.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use OneTeamSoftware\WC\Shipping\Service\GlossaryService;

defined('ABSPATH') || exit;

final class GlossaryAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-carrier-glossary',
				__('List carrier glossary', 'php-wc-shipping'),
				'List carrier value glossaries (signature types, package types, currencies, statuses, etc.). Omit type to return all.',
				[$this, 'handleListGlossary'],
				[
					'type' => 'object',
					'properties' => [
						'type' => ['type' => 'string', 'description' => 'Glossary type to return; omit for all.'],
					],
				],
				[
					// The declared shape must be the shape the handler returns, or
					// core rejects the call on EVERY execute(): 'glossary' is the
					// NAME of the requested type (a string), and the entries
					// themselves travel under 'entries'. Declaring 'glossary' as
					// an object made every glossary call fail with
					// "output[glossary] is not of type object".
					'glossary' => ['type' => 'string', 'description' => 'Name of the requested glossary type.'],
					'entries' => ['type' => 'object', 'description' => 'Entries for the requested glossary type.'],
					'glossaries' => ['type' => 'object', 'description' => 'All glossaries when no type is given.'],
					// An unknown type and a missing adapter are answered with the
					// error, so the error path is a declared output too.
					'error' => ['type' => 'string', 'description' => 'Present only when the glossary could not be listed.'],
				],
			],
		];
	}

	/**
	 * Lists carrier glossary entries (all or a single type) from the adapter's Types catalog.
	 *
	 * Two shapes, one per branch, and both are declared by the ability's
	 * output schema:
	 *
	 * - a type was given: {'glossary': <type name>, 'entries': {<id>: <label>}}
	 * - no type was given: {'glossaries': {<type>: {<id>: <label>}}}
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleListGlossary(array $input): array
	{
		$service = new GlossaryService($this->plugin);

		$types = $service->getTypes();
		if ($types === null) {
			return ['error' => 'Carrier adapter is not available.'];
		}

		$glossaryTypes = $service->getSupportedTypes();
		$requestedType = isset($input['type']) ? sanitize_text_field((string) $input['type']) : '';

		if ($requestedType !== '' && !in_array($requestedType, $glossaryTypes, true)) {
			return ['error' => sprintf(
				"Unknown glossary type '%s'. Supported: %s",
				$requestedType,
				implode(', ', $glossaryTypes)
			)
			];
		}

		if ($requestedType !== '') {
			return ['glossary' => $requestedType, 'entries' => $service->fetchEntries($types, $requestedType)];
		}

		return ['glossaries' => $service->fetchAllGlossaries($types)];
	}

	/**
	 * The values this carrier accepts.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'carrier';
	}
}
