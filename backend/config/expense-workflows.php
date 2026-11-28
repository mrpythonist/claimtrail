<?php

/**
 * Built-in expense recovery workflow templates (v2.1.2).
 *
 * Each template is a ready-made workflow for one charge
 * category: it fires when a claim of that category is
 * created, checks the evidence, asks an operations manager
 * to approve, prepares a claim package draft, and notifies
 * the team. Installing a template creates an ordinary
 * workflow the organization can then edit, deactivate, or
 * delete like any other: the template is only a starting
 * point, and no step sends anything outside the app.
 * Prepare package assembles a draft package locally; notify
 * writes in-app notifications only.
 *
 * Steps use only the existing step types, so the engine
 * needs no change to run them.
 */
return [
    'lumper_recovery' => [
        'name' => 'Lumper Fee Recovery',
        'description' => 'Recover lumper fees: check the lumper receipt is attached, get an operations manager approval, then prepare the claim package draft.',
        'claim_category' => 'lumper',
        'trigger' => 'claim.created',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'lumper'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Lumper fee claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'toll_recovery' => [
        'name' => 'Toll Recovery',
        'description' => 'Recover toll charges: check the toll receipts are attached, get an operations manager approval, then prepare the claim package draft.',
        'claim_category' => 'tolls',
        'trigger' => 'claim.created',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'tolls'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Toll claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'fuel_surcharge_recovery' => [
        'name' => 'Fuel Surcharge Recovery',
        'description' => 'Recover fuel surcharges: check the supporting receipts are attached, get an operations manager approval, then prepare the claim package draft.',
        'claim_category' => 'fuel_surcharge',
        'trigger' => 'claim.created',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'fuel_surcharge'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Fuel surcharge claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
    'storage_recovery' => [
        'name' => 'Storage Fee Recovery',
        'description' => 'Recover storage fees: check the storage receipts are attached, get an operations manager approval, then prepare the claim package draft.',
        'claim_category' => 'storage',
        'trigger' => 'claim.created',
        'conditions' => [
            ['field' => 'claim.claim_category', 'operator' => 'equals', 'value' => 'storage'],
        ],
        'steps' => [
            ['type' => 'evidence_check'],
            ['type' => 'approval', 'role' => 'operations_manager'],
            ['type' => 'prepare_package'],
            ['type' => 'notify', 'message' => 'Storage fee claim is ready for submission review.', 'permission' => 'view-claims'],
        ],
    ],
];
