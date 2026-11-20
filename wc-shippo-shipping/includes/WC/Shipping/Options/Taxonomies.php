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

namespace OneTeamSoftware\WC\Shipping\Options;

/**
 * Free-owned taxonomy option list for the settings form's (PRO-teaser) condition dropdowns.
 *
 * Returns product-taxonomy term options keyed `<taxonomy>|<term-slug>` with values
 * `<Taxonomy Label>: <Term Name>`, self-contained (no cached-options base / builder cluster),
 * so the free readable build does not depend on the rule package. The condition fields these
 * populate are disabled PRO teasers; this only fills their option list.
 */
class Taxonomies
{
	/**
	 * Text domain (kept for constructor-signature parity with the callers' expectation).
	 *
	 * @var string
	 */
	private string $textDomain;

	/**
	 * @param string $textDomain
	 */
	public function __construct(string $textDomain)
	{
		$this->textDomain = $textDomain;
	}

	/**
	 * Returns product-taxonomy term options keyed as `<taxonomy>|<term-slug>`.
	 *
	 * @return array<string, string>
	 */
	public function getOptions(): array
	{
		$taxonomyOptions = [];

		$productTaxonomies = get_object_taxonomies('product', 'objects');
		foreach ($productTaxonomies as $productTaxonomy) {
			$terms = get_terms(['taxonomy' => $productTaxonomy->name]);
			if (!is_array($terms)) {
				continue;
			}

			foreach ($terms as $term) {
				if (is_object($term) && property_exists($term, 'slug') && property_exists($term, 'name')) {
					$taxonomyOptions[$productTaxonomy->name . '|' . $term->slug] = $productTaxonomy->label . ': ' . $term->name;
				}
			}
		}

		return $taxonomyOptions;
	}
}
