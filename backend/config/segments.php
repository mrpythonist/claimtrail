<?php

/**
 * Built-in transportation segment profiles (v3.1.0, second
 * version of Phase 8).
 *
 * These are in-app operational profiles, NOT market research.
 * No interviews, customers, survey results, or demand figures
 * went into them: each profile states, for one kind of
 * trucking operation, which of the app's charge categories
 * normally apply to it, which evidence the app asks for, and
 * the submission window the app defaults to. The profiles are
 * derived from the trucking domain the app already models
 * (detention, layover, TONU, lumper, storage, and the rest of
 * the fourteen charge categories) and from the evidence
 * categories the app already collects. An organization enables
 * a segment it operates in and may narrow the seeded lists;
 * the segment's resolved configuration is what a claim in
 * that segment is checked against.
 *
 * Seeded defaults per segment:
 *
 * - charge_categories: the claim categories a claim in this
 *   segment may use. A category outside the list is refused
 *   with a 422 when the claim is created.
 * - evidence: the document categories the segment asks for,
 *   with a minimum file count each (1-10) and whether the
 *   category is required. Readiness counts these alongside
 *   the organization's own evidence requirements; when both
 *   name the same category, the larger minimum wins.
 * - deadline_days: the submission window in days the app
 *   defaults to for a claim in this segment when no explicit
 *   deadline was given and no organization deadline setting
 *   applies.
 */
return [

    'dry_van' => [
        'key' => 'dry_van',
        'name' => 'Dry Van',
        'description' => 'Enclosed box-trailer freight: general cargo that needs no temperature control and no open-deck loading.',
        'detention_pattern' => 'Detention at shipper and receiver docks; layover when the next load is not ready.',
        'charge_categories' => [
            'detention', 'layover', 'tonu', 'additional_stop',
            'additional_miles', 'storage', 'redelivery',
            'cancellation', 'after_hours',
        ],
        'evidence' => [
            ['document_category' => 'bill_of_lading', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'proof_of_delivery', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'arrival_departure_record', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'rate_confirmation', 'min_files' => 1, 'is_required' => false],
        ],
        'deadline_days' => 14,
    ],

    'reefer' => [
        'key' => 'reefer',
        'name' => 'Reefer',
        'description' => 'Temperature-controlled freight: food, produce, and other loads carried in a refrigerated trailer.',
        'detention_pattern' => 'Detention at cold-storage docks, where loading and unloading wait on temperature checks and dock scheduling.',
        'charge_categories' => [
            'detention', 'layover', 'tonu', 'fuel_surcharge',
            'storage', 'redelivery', 'cancellation', 'after_hours',
        ],
        'evidence' => [
            ['document_category' => 'bill_of_lading', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'proof_of_delivery', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'arrival_departure_record', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'receipt', 'min_files' => 2, 'is_required' => true],
            ['document_category' => 'rate_confirmation', 'min_files' => 1, 'is_required' => false],
        ],
        'deadline_days' => 14,
    ],

    'flatbed' => [
        'key' => 'flatbed',
        'name' => 'Flatbed',
        'description' => 'Open-deck freight: machinery, steel, lumber, and other loads secured on an open trailer with straps, chains, and tarps.',
        'detention_pattern' => 'Detention at loading sites while the load is secured and tarped, and at receivers while it is unloaded by crane or forklift.',
        'charge_categories' => [
            'detention', 'layover', 'tonu', 'lumper',
            'additional_stop', 'additional_miles', 'tolls',
            'trailer_cleaning', 'after_hours',
        ],
        'evidence' => [
            ['document_category' => 'bill_of_lading', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'proof_of_delivery', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'arrival_departure_record', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'driver_photo', 'min_files' => 2, 'is_required' => true],
            ['document_category' => 'rate_confirmation', 'min_files' => 1, 'is_required' => false],
        ],
        'deadline_days' => 30,
    ],

    'tanker' => [
        'key' => 'tanker',
        'name' => 'Tanker',
        'description' => 'Liquid and bulk freight: fuel, chemicals, and food-grade liquids carried in a tank trailer.',
        'detention_pattern' => 'Detention at loading racks and wash stations; unloading waits on tank inspection and cleaning.',
        'charge_categories' => [
            'detention', 'layover', 'tonu', 'trailer_cleaning',
            'fuel_surcharge', 'tolls', 'after_hours',
        ],
        'evidence' => [
            ['document_category' => 'bill_of_lading', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'proof_of_delivery', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'arrival_departure_record', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'receipt', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'rate_confirmation', 'min_files' => 1, 'is_required' => false],
        ],
        'deadline_days' => 30,
    ],

    'intermodal' => [
        'key' => 'intermodal',
        'name' => 'Intermodal',
        'description' => 'Container freight moved by a mix of rail and truck: drayage between rail ramps, ports, and final delivery.',
        'detention_pattern' => 'Detention at rail ramps and ports waiting on container release; storage while the container sits at the terminal.',
        'charge_categories' => [
            'detention', 'layover', 'storage', 'redelivery',
            'additional_miles', 'tolls', 'cancellation',
        ],
        'evidence' => [
            ['document_category' => 'bill_of_lading', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'proof_of_delivery', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'arrival_departure_record', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'appointment_confirmation', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'rate_confirmation', 'min_files' => 1, 'is_required' => false],
        ],
        'deadline_days' => 21,
    ],

    'ltl' => [
        'key' => 'ltl',
        'name' => 'LTL',
        'description' => 'Less-than-truckload freight: several shippers share one trailer, with multiple stops on a single route.',
        'detention_pattern' => 'Detention spread across several stops on one route; an extra stop or a missed delivery window cascades into the next stops.',
        'charge_categories' => [
            'detention', 'additional_stop', 'additional_miles',
            'storage', 'redelivery', 'lumper', 'after_hours',
        ],
        'evidence' => [
            ['document_category' => 'bill_of_lading', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'proof_of_delivery', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'arrival_departure_record', 'min_files' => 1, 'is_required' => true],
            ['document_category' => 'rate_confirmation', 'min_files' => 1, 'is_required' => false],
        ],
        'deadline_days' => 14,
    ],

];
