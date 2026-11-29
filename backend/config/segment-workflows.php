<?php

/**
 * Built-in transportation segment workflow templates (v3.1.0).
 *
 * One template per seeded segment, following the same shape
 * as config/expense-workflows.php and
 * config/regional-workflows.php so the existing template
 * install endpoint can install them unchanged. The segment
 * differences are operational only and are stated in the
 * template itself:
 *
 * - The evidence the workflow asks for (the document a
 *   segment's detention claim normally carries).
 * - The notice window the description states (the number of
 *   days after the event the claim is normally raised in).
 *
 * None of this is legal advice and none of it is a claim
 * about any law: the windows and document lists are the
 * operational practice the app models, and the organization
 * edits the installed workflow like any other. Steps use only
 * the existing step types, so the engine needs no change.
 */
return [
    'dry_van_detention_documentation' => [
        'name' => 'Dry Van Detention Documentation',
        'description' => 'Detention claims for dry van loads: check the signed detention notice and the arrival/departure timestamps are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 14 days after the event.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'segment' => 'dry_van',
        'segment_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps. Notice window normally stated as 14 days after the event.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Dry van detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'reefer_detention_documentation' => [
        'name' => 'Reefer Detention Documentation',
        'description' => 'Detention claims for reefer loads: check the signed detention notice, the arrival/departure timestamps, and the temperature receipts are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 14 days after the event.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'segment' => 'reefer',
        'segment_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps plus temperature receipts. Notice window normally stated as 14 days after the event.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Reefer detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'flatbed_detention_documentation' => [
        'name' => 'Flatbed Detention Documentation',
        'description' => 'Detention claims for flatbed loads: check the signed detention notice, the arrival/departure timestamps, and the load securement photographs are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 30 days after the event.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'segment' => 'flatbed',
        'segment_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps plus load securement photographs. Notice window normally stated as 30 days after the event.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Flatbed detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'tanker_detention_documentation' => [
        'name' => 'Tanker Detention Documentation',
        'description' => 'Detention claims for tanker loads: check the signed detention notice, the arrival/departure timestamps, and the wash receipt are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 30 days after the event.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'segment' => 'tanker',
        'segment_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps plus the wash receipt. Notice window normally stated as 30 days after the event.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Tanker detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'intermodal_detention_documentation' => [
        'name' => 'Intermodal Detention Documentation',
        'description' => 'Detention claims for intermodal loads: check the signed detention notice, the arrival/departure timestamps, and the ramp appointment confirmation are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 21 days after the event.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'segment' => 'intermodal',
        'segment_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps plus the ramp appointment confirmation. Notice window normally stated as 21 days after the event.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Intermodal detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'ltl_detention_documentation' => [
        'name' => 'LTL Detention Documentation',
        'description' => 'Detention claims for LTL loads: check the signed detention notice and the arrival/departure timestamps are attached, get an operations manager approval, then prepare the claim package draft. Notice window normally stated as 14 days after the event.',
        'claim_category' => 'detention',
        'trigger' => 'claim.created',
        'segment' => 'ltl',
        'segment_notes' => 'Evidence normally carried: signed detention notice plus arrival and departure timestamps. Notice window normally stated as 14 days after the event.',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'detention'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'LTL detention claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
];
