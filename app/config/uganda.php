<?php
defined('KOPII_APP') or exit('Direct access denied.');

/**
 * Ugandan Cities, Regions & Marketplace Taxonomies
 */
return [
    'cities' => [
        'Kampala',
        'Entebbe',
        'Wakiso',
        'Mukono',
        'Jinja',
        'Mbarara',
        'Gulu',
        'Fort Portal',
        'Mbale',
        'Lira',
        'Masaka',
        'Hoima',
        'Arua',
        'Kabale',
        'Soroti',
        'Kasese',
        'Mityana',
        'Iganga',
    ],

    // The towns shown as one-tap chips above search results, busiest first.
    'top_towns' => ['Kampala', 'Entebbe', 'Jinja', 'Mbarara', 'Gulu'],

    // Rough centre of each town (latitude, longitude). Used only in the visitor's own browser by the
    // "Near me" chip, to pick the nearest town; the visitor's position is never sent to Kopii.
    'town_coords' => [
        'Kampala' => [0.3476, 32.5825], 'Entebbe' => [0.0512, 32.4637], 'Wakiso' => [0.4044, 32.4594],
        'Mukono' => [0.3533, 32.7553], 'Jinja' => [0.4479, 33.2026], 'Mbarara' => [-0.6072, 30.6545],
        'Gulu' => [2.7724, 32.2881], 'Fort Portal' => [0.6710, 30.2750], 'Mbale' => [1.0821, 34.1750],
        'Lira' => [2.2499, 32.8999], 'Masaka' => [-0.3338, 31.7341], 'Hoima' => [1.4331, 31.3524],
        'Arua' => [3.0201, 30.9111], 'Kabale' => [-1.2486, 29.9899], 'Soroti' => [1.7146, 33.6111],
        'Kasese' => [0.1833, 30.0833], 'Mityana' => [0.4175, 32.0228], 'Iganga' => [0.6092, 33.4686],
    ],

    // Suggestions for the "area" box (anyone can still type another place). Kampala's five divisions first,
    // then the neighbourhoods and nearby places people actually search by.
    'kampala_areas' => [
        'Kampala Central',
        'Kawempe',
        'Makindye',
        'Nakawa',
        'Rubaga',
        'Kololo',
        'Nakasero',
        'Ntinda',
        'Bugolobi',
        'Muyenga',
        'Kamwokya',
        'Naguru',
        'Najjera',
        'Kira',
        'Kyanja',
        'Kisaasi',
        'Bukoto',
        'Lubowa',
        'Kansanga',
        'Kabalagala',
        'Munyonyo',
        'Namugongo',
        'Nsambya',
        'Wandegeya',
        'Makerere',
        'Industrial Area',
        'Mengo',
        'Entebbe Road',
        'Gayaza Road',
        'Jinja Road',
    ],

    'response_times' => [
        'Within 30 minutes',
        'Within 1 hour',
        'Within 2 hours',
        'Same business day',
        'Within 24 hours',
    ],

    'price_units' => [
        'per session',
        'per event',
        'per day',
        'per project',
        'per hour',
        'starting from',
    ],

    // What a product is sold by. Shown next to the price: "UGX 45,000 per kg".
    'product_units' => [
        'each',
        'per pair',
        'per set',
        'per dozen',
        'per kg',
        'per litre',
        'per bag',
        'per metre',
        'per carton',
    ],

    'stock_statuses' => [
        'in_stock'      => 'In stock',
        'low_stock'     => 'Low stock',
        'made_to_order' => 'Made to order',
        'out_of_stock'  => 'Out of stock',
    ],

    'product_conditions' => [
        'new'         => 'New',
        'used'        => 'Used',
        'refurbished' => 'Refurbished',
    ],

    // Kinds of public opportunity a client or business can post for providers to answer.
    'opportunity_kinds' => [
        'project' => 'Project / gig',
        'job'     => 'Job',
        'tender'  => 'Tender / quotation',
        'supply'  => 'Supply request',
    ],
];
