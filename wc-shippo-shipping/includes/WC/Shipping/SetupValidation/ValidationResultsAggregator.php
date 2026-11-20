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

namespace OneTeamSoftware\WC\Shipping\SetupValidation;

use OneTeamSoftware\WP\FormSectionValidator\FormSectionValidatorAjax;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

/**
 * Aggregates validator results into the visible accordion sections.
 *
 * Validators may emit results for subsection/advisory ids such as
 * `products_valid` or `parcel_adjustments`, but the UI only renders top-level
 * items with a tab. This helper routes those results to the main visible
 * section and merges multiple validator outputs into one section result.
 */
class ValidationResultsAggregator
{
	/**
	 * Aggregate raw validator results into visible checklist sections.
	 *
	 * @param array<string, array<string, mixed>> $results Raw validator results keyed by validator id
	 * @param array<string, array<string, mixed>> $items   Validation items configuration
	 * @return array<string, array<string, mixed>> Aggregated results keyed by visible item id
	 */
	public function aggregateResultsBySection(array $results, array $items): array
	{
		$context = $this->buildMappingContext($items);
		$statusPriority = FormSectionValidatorAjax::getStatusPriority();
		$aggregated = [];

		foreach ($results as $validatorId => $result) {
			$targetItemId = $this->resolveTargetItemId($validatorId, $result, $context);
			if ($targetItemId === null) {
				continue;
			}

			$normalizedResult = $this->normalizeResultForDisplay($validatorId, $targetItemId, $result, $context);
			if (!isset($aggregated[$targetItemId])) {
				$aggregated[$targetItemId] = $normalizedResult;
				continue;
			}

			$aggregated[$targetItemId] = $this->mergeResults(
				$aggregated[$targetItemId],
				$normalizedResult,
				$statusPriority,
				$validatorId === $targetItemId
			);
		}

		return $aggregated;
	}

	/**
	 * Build lookup maps needed to route raw validator results.
	 *
	 * @param array<string, array<string, mixed>> $items Validation items configuration
	 * @return array<string, array<string, string>>
	 */
	protected function buildMappingContext(array $items): array
	{
		$sectionToVisibleItem = [];
		$itemIdToVisibleItem = [];
		$visibleItemIds = [];

		foreach ($items as $itemId => $item) {
			$isVisible = !empty($item['tabId']) && empty($item['parent']);
			if ($isVisible) {
				$visibleItemIds[$itemId] = $itemId;
				$itemIdToVisibleItem[$itemId] = $itemId;

				$type = (string) ($item['type'] ?? $itemId);
				$sectionToVisibleItem[$type] = $itemId;

				$tabId = (string) ($item['tabId'] ?? '');
				if ($tabId !== '') {
					$sectionFromTab = preg_replace('/_title$/', '', $tabId);
					$sectionToVisibleItem[$sectionFromTab] = $itemId;
				}
			}
		}

		foreach ($items as $itemId => $item) {
			if (!isset($itemIdToVisibleItem[$itemId])) {
				$type = (string) ($item['type'] ?? $itemId);
				if (isset($sectionToVisibleItem[$type])) {
					$itemIdToVisibleItem[$itemId] = $sectionToVisibleItem[$type];
				}
			}

			if (!empty($item['children']) && is_array($item['children'])) {
				foreach ($item['children'] as $childId => $child) {
					$childType = (string) ($child['type'] ?? $childId);
					$itemIdToVisibleItem[$childId] = $itemId;
					$sectionToVisibleItem[$childType] = $itemId;
				}
			}
		}

		return [
			'sectionToVisibleItem' => $sectionToVisibleItem,
			'itemIdToVisibleItem' => $itemIdToVisibleItem,
			'visibleItemIds' => $visibleItemIds,
		];
	}

	/**
	 * Resolve the visible item id that should receive a validator result.
	 *
	 * @param string $validatorId Validator id from the raw result map
	 * @param array<string, mixed> $result      Raw validator result
	 * @param array<string, array<string, string>> $context     Routing context
	 * @return string|null Visible item id or null when the result cannot be mapped
	 */
	protected function resolveTargetItemId(string $validatorId, array $result, array $context): ?string
	{
		if (isset($context['visibleItemIds'][$validatorId])) {
			return $validatorId;
		}

		$section = $result['section'] ?? null;
		if (is_string($section) && isset($context['sectionToVisibleItem'][$section])) {
			return $context['sectionToVisibleItem'][$section];
		}

		return $context['itemIdToVisibleItem'][$validatorId] ?? null;
	}

	/**
	 * Normalize a raw result for accordion display.
	 *
	 * When a validator is routed to a different visible section, its summary
	 * message must still be preserved in the details because the accordion card
	 * headline comes from the section's status descriptions, not the validator.
	 *
	 * @param string                             $validatorId  Validator id from the raw result map
	 * @param string                             $targetItemId Visible item id receiving the result
	 * @param array<string, mixed>               $result       Raw validator result
	 * @param array<string, array<string, string>> $context      Routing context
	 * @return array<string, mixed> Normalized result
	 */
	protected function normalizeResultForDisplay(string $validatorId, string $targetItemId, array $result, array $context): array
	{
		$normalized = $result;
		$details = $this->normalizeDetails($result['details'] ?? null);

		$isChildOrAdvisoryItem = isset($context['itemIdToVisibleItem'][$validatorId]);
		if ($validatorId !== $targetItemId && $isChildOrAdvisoryItem) {
			$message = (string) ($result['message'] ?? '');
			if ($message !== '') {
				array_unshift($details['issues'], $message);
				$details['issues'] = array_values(array_unique($details['issues']));
			}
		}

		$normalized['details'] = $this->finalizeDetails($details);

		return $normalized;
	}

	/**
	 * Merge two results targeting the same visible accordion section.
	 *
	 * @param array<string, mixed> $existing            Existing aggregated result
	 * @param array<string, mixed> $incoming            Incoming result to merge
	 * @param array<string, int> $statusPriority      Status severity lookup
	 * @param bool $preferIncomingOnTie Prefer the incoming result as the display base when severities are equal
	 * @return array<string, mixed> Merged result
	 */
	protected function mergeResults(
		array $existing,
		array $incoming,
		array $statusPriority,
		bool $preferIncomingOnTie = false
	): array {
		$existingPriority = $statusPriority[$existing['status'] ?? ValidationResult::STATUS_PENDING] ?? 0;
		$incomingPriority = $statusPriority[$incoming['status'] ?? ValidationResult::STATUS_PENDING] ?? 0;

		$useIncomingAsBase = $incomingPriority > $existingPriority
			|| ($incomingPriority === $existingPriority && $preferIncomingOnTie);

		$base = $useIncomingAsBase ? $incoming : $existing;
		$other = $useIncomingAsBase ? $existing : $incoming;

		$baseDetails = $this->normalizeDetails($base['details'] ?? null);
		$otherDetails = $this->normalizeDetails($other['details'] ?? null);
		$baseDetails['issues'] = array_values(array_unique(array_merge($baseDetails['issues'], $otherDetails['issues'])));

		if ($baseDetails['solution'] === null) {
			$baseDetails['solution'] = $otherDetails['solution'];
		}

		if ($baseDetails['link'] === null) {
			$baseDetails['link'] = $otherDetails['link'];
		}

		$base['details'] = $this->finalizeDetails($baseDetails);

		return $base;
	}

	/**
	 * Normalize the details payload into a predictable structure.
	 *
	 * @param mixed $details Raw details value
	 * @return array{issues: array<int, string>, solution: string|null, link: array<string, string>|null}
	 */
	protected function normalizeDetails($details): array
	{
		$issues = [];
		if (is_array($details['issues'] ?? null)) {
			foreach ($details['issues'] as $issue) {
				if (is_string($issue) && $issue !== '') {
					$issues[] = $issue;
				}
			}
		}

		$link = null;
		if (is_array($details['link'] ?? null)) {
			$url = $details['link']['url'] ?? null;
			$text = $details['link']['text'] ?? null;
			if (is_string($url) && is_string($text) && $url !== '' && $text !== '') {
				$link = ['url' => $url, 'text' => $text];
			}
		}

		return [
			'issues' => array_values(array_unique($issues)),
			'solution' => is_string($details['solution'] ?? null) ? $details['solution'] : null,
			'link' => $link,
		];
	}

	/**
	 * Convert normalized details back to the stored result shape.
	 *
	 * @param array{issues: array<int, string>, solution: string|null, link: array<string, string>|null} $details Normalized details
	 * @return array<string, mixed>|null
	 */
	protected function finalizeDetails(array $details): ?array
	{
		$final = [];
		if (!empty($details['issues'])) {
			$final['issues'] = $details['issues'];
		}

		if ($details['solution'] !== null) {
			$final['solution'] = $details['solution'];
		}

		if ($details['link'] !== null) {
			$final['link'] = $details['link'];
		}

		return empty($final) ? null : $final;
	}
}
