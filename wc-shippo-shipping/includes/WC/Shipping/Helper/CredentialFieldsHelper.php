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

namespace OneTeamSoftware\WC\Shipping\Helper;

/**
 * Which integration form fields hold a carrier's credentials.
 *
 * A masked field IS the declaration that its value is a secret: every carrier
 * declares its API key as `password`, and nothing else in a carrier form is one.
 * That single rule was being re-decided in five places, and it had already
 * drifted -- OrderUtils had independently concluded the answer was `text`, so
 * auto-export silently dropped every item on stores that were fully configured
 * (support ticket 8663). Three carriers (ShipEngine, ShippyPro, ShipStation V2)
 * declare no text field at all, so on those it could never have worked.
 *
 * One definition, so the next disagreement cannot happen quietly.
 */
class CredentialFieldsHelper
{
	/**
	 * The field type a carrier uses to declare a secret.
	 */
	private const CREDENTIAL_FIELD_TYPE = 'password';

	/**
	 * Whether this form field holds a credential.
	 *
	 * @param array<string, mixed> $field Single integration form field definition.
	 * @return bool
	 */
	public static function isCredentialField(array $field): bool
	{
		return ($field['type'] ?? '') === self::CREDENTIAL_FIELD_TYPE;
	}

	/**
	 * The credential fields of an integration form, keyed as they arrived.
	 *
	 * $allFieldsWhenNoneDeclared exists because two callers genuinely want it and
	 * two genuinely do not, and that difference used to be an accident of which
	 * copy you happened to read. Validation wants something to check when a
	 * carrier declares no password field at all -- better to test every field
	 * than to report "no credentials configured" on a working store. Deciding
	 * whether a vendor may export, or which keys survive a reset, wants the
	 * literal answer: no credential fields means no credentials.
	 *
	 * @param array<string, array<string, mixed>> $formFields Integration form fields.
	 * @param bool $allFieldsWhenNoneDeclared Fall back to every field when the form declares no credential field.
	 * @return array<string, array<string, mixed>>
	 */
	public static function filterCredentialFields(array $formFields, bool $allFieldsWhenNoneDeclared = false): array
	{
		$credentialFields = [];
		foreach ($formFields as $key => $field) {
			if (is_array($field) && self::isCredentialField($field)) {
				$credentialFields[$key] = $field;
			}
		}

		if ($credentialFields === [] && $allFieldsWhenNoneDeclared) {
			return $formFields;
		}

		return $credentialFields;
	}
}
