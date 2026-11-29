<?php

/**
 * Built-in regional detention workflow templates (v3.0.0).
 *
 * One template per region, following the same shape as
 * config/expense-workflows.php so the existing template
 * install endpoint can install them unchanged. The regional
 * differences are operational only and are stated in the
 * template itself:
 *
 * - The evidence the workflow asks for (the document a
 *   region's detention claim normally carries).
 * - The notice window the description states (the number of
 *   days after the event the claim is normally raised in).
 * - The currency the amounts are normally recorded in.
 *
 * None of this is legal advice and none of it is a claim
 * about any law: the windows and document lists are the
 * operational practice the app models, and the organization
 * edits the installed workflow like any other. Steps use only
 * the existing step types, so the engine needs no change.
 */
return [
    'us_detention_documentation' => [
        'name' => 'US Detention Documentation',
        'description' => 'Detention claims for US loads: check the signed detention notice and the arrival/departure timestamps are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 14 days after the event; amounts in USD.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'region' => 'US',
        'country' => 'US',
        'currency' => 'USD',
        'region_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps. Notice window normally stated as 14 days after the event. Amounts normally recorded in USD.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'US detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'eu_detention_documentation' => [
        'name' => 'EU Detention Documentation',
        'description' => 'Detention claims for EU loads: check the CMR consignment note and the arrival/departure timestamps are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 30 days after the event; amounts in EUR.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'region' => 'EU',
        'country' => 'DE',
        'currency' => 'EUR',
        'region_notes' => 'Evidence normally carried: CMR consignment note plus arrival and departure timestamps. Notice window normally stated as 30 days after the event. Amounts normally recorded in EUR.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'EU detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'uk_detention_documentation' => [
        'name' => 'UK Detention Documentation',
        'description' => 'Detention claims for UK loads: check the signed proof of delivery and the detention notice are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 14 days after the event; amounts in GBP.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'region' => 'UK',
        'country' => 'GB',
        'currency' => 'GBP',
        'region_notes' => 'Evidence normally carried: signed proof of delivery plus the detention notice. Notice window normally stated as 14 days after the event. Amounts normally recorded in GBP.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'UK detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
];
