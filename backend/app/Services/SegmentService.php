<?php

namespace App\Services;

use App\EvidenceDocumentCategory;
use App\Models\Organization;

/**
 * Transportation segments (v3.1.0, second version of Phase 8).
 *
 * The service behind the /segments surface. Everything it
 * serves is bundled seed data from config/segments.php:
 * in-app operational profiles for six kinds of trucking
 * operation, not market research. No interviews, customers,
 * survey results, or demand figures went into them, and none
 * are invented anywhere in this surface: the "demand signal"
 * is simply what the organization itself records — which
 * segments it operates in and how interested it is in each
 * one — stored in the organization's own settings and
 * summarized only for that organization.
 *
 * How a segment resolves for an organization:
 *
 * 1. The seeded profile from config/segments.php (charge
 *    categories, evidence requirements, deadline window).
 * 2. The organization's own overrides, stored under
 *    settings['segments'][key]: it may narrow the charge
 *    categories, change evidence minimums, or change the
 *    deadline window. Sending a key as null clears the
 *    override, so the value falls back to the seed.
 *
 * The resolved configuration is what a claim in that segment
 * is checked against: its category must be in the resolved
 * charge categories, its evidence readiness counts the
 * resolved evidence list, and its default deadline comes from
 * the resolved deadline window.
 */
class SegmentService
{
    /**
     * The interest levels an organization may record for a
     * segment it does not operate in yet.
     *
     * @return array<int, string>
     */
    public static function interests(): array
    {
        return ['operating', 'interested', 'evaluating', 'not_interested'];
    }

    /**
     * Every seeded segment key.
     *
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys(config('segments', []));
    }

    /**
     * Every seeded segment profile, keyed by segment key.
     *
     * @return array<string, array<string, mixed>>
     */
    public function segments(): array
    {
        return config('segments', []);
    }

    /**
     * One seeded segment profile by key, or null.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $key): ?array
    {
        $segment = config('segments.'.strtolower($key));

        return is_array($segment) ? $segment : null;
    }

    /**
     * The organization's recorded per-segment overrides,
     * as stored under settings['segments'].
     *
     * @return array<string, array<string, mixed>>
     */
    public function orgConfig(Organization $organization): array
    {
        $segments = ($organization->settings ?? [])['segments'] ?? [];

        return is_array($segments) ? $segments : [];
    }

    /**
     * The resolved configuration of every segment for an
     * organization: seeded defaults merged with the
     * organization's own overrides, plus where each value
     * came from.
     *
     * @return array<string, array<string, mixed>>
     */
    public function resolve(Organization $organization): array
    {
        $overrides = $this->orgConfig($organization);
        $resolved = [];

        foreach ($this->segments() as $key => $seeded) {
            $override = $overrides[$key] ?? [];
            $override = is_array($override) ? $override : [];

            $operates = (bool) ($override['operates'] ?? false);
            $interest = $override['interest'] ?? null;
            $interest = in_array($interest, self::interests(), true) ? $interest : null;

            // Operating in a segment is the strongest demand
            // signal there is: when nothing else was recorded,
            // the resolved interest reads 'operating'.
            $resolvedInterest = $interest ?? ($operates ? 'operating' : null);

            $chargeCategories = $override['charge_categories'] ?? null;
            $chargeCategories = is_array($chargeCategories) && $chargeCategories !== []
                ? array_values(array_intersect($chargeCategories, $seeded['charge_categories']))
                : $seeded['charge_categories'];

            $evidence = $override['evidence'] ?? null;
            $evidence = is_array($evidence) && $evidence !== []
                ? $this->normalizeEvidence($evidence)
                : $seeded['evidence'];

            $deadlineDays = $override['deadline_days'] ?? null;
            $deadlineDays = is_int($deadlineDays) && $deadlineDays >= 1 && $deadlineDays <= 180
                ? $deadlineDays
                : (int) $seeded['deadline_days'];

            $resolved[$key] = [
                'key' => $seeded['key'],
                'name' => $seeded['name'],
                'description' => $seeded['description'],
                'detention_pattern' => $seeded['detention_pattern'],
                'operates' => $operates,
                'interest' => $resolvedInterest,
                'charge_categories' => $chargeCategories,
                'evidence' => $evidence,
                'deadline_days' => $deadlineDays,
                'sources' => [
                    'operates' => array_key_exists('operates', $override) ? 'organization' : 'seeded',
                    'interest' => array_key_exists('interest', $override) ? 'organization' : 'seeded',
                    'charge_categories' => array_key_exists('charge_categories', $override) ? 'organization' : 'seeded',
                    'evidence' => array_key_exists('evidence', $override) ? 'organization' : 'seeded',
                    'deadline_days' => array_key_exists('deadline_days', $override) ? 'organization' : 'seeded',
                ],
            ];
        }

        return $resolved;
    }

    /**
     * The organization's own demand summary: how many
     * segments it operates in and how interested it is in
     * the rest. Counts only this organization's recorded
     * signals; nothing is aggregated across organizations.
     *
     * @return array<string, mixed>
     */
    public function summary(Organization $organization): array
    {
        $resolved = $this->resolve($organization);
        $counts = [
            'total' => count($resolved),
            'operating' => 0,
            'interested' => 0,
            'evaluating' => 0,
            'not_interested' => 0,
            'unrecorded' => 0,
        ];

        foreach ($resolved as $segment) {
            // Counted by resolved interest, which already folds
            // "operates" into 'operating' when nothing else was
            // recorded, so every segment lands in exactly one
            // bucket.
            match ($segment['interest']) {
                'operating' => $counts['operating']++,
                'interested' => $counts['interested']++,
                'evaluating' => $counts['evaluating']++,
                'not_interested' => $counts['not_interested']++,
                default => $counts['unrecorded']++,
            };
        }

        return $counts;
    }

    /**
     * The charge categories a claim in this segment may use,
     * after the organization's overrides.
     *
     * @return array<int, string>
     */
    public function effectiveChargeCategories(string $key, Organization $organization): array
    {
        return $this->resolve($organization)[$key]['charge_categories'] ?? [];
    }

    /**
     * The evidence requirements a claim in this segment is
     * checked against, after the organization's overrides.
     *
     * @return array<int, array<string, mixed>>
     */
    public function effectiveEvidence(string $key, Organization $organization): array
    {
        return $this->resolve($organization)[$key]['evidence'] ?? [];
    }

    /**
     * The default submission window, in days, for a claim in
     * this segment, after the organization's overrides.
     */
    public function effectiveDeadlineDays(string $key, Organization $organization): int
    {
        return (int) ($this->resolve($organization)[$key]['deadline_days'] ?? 14);
    }

    /**
     * Normalize an evidence list to the stored shape: only
     * known document categories, min_files clamped to 1-10,
     * is_required as a boolean. Unknown categories are
     * dropped, not stored.
     *
     * @param  array<int, array<string, mixed>>  $evidence
     * @return array<int, array<string, mixed>>
     */
    public function normalizeEvidence(array $evidence): array
    {
        $known = EvidenceDocumentCategory::values();
        $normalized = [];

        foreach ($evidence as $item) {
            if (! is_array($item)) {
                continue;
            }

            $category = (string) ($item['document_category'] ?? '');

            if (! in_array($category, $known, true)) {
                continue;
            }

            $normalized[] = [
                'document_category' => $category,
                'min_files' => max(1, min(10, (int) ($item['min_files'] ?? 1))),
                'is_required' => (bool) ($item['is_required'] ?? true),
            ];
        }

        return $normalized;
    }
}
