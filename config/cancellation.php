<?php

return [
    'default' => 'flexible',
    'version' => 1,
    // Deadlines are inclusive and measured backwards from the booked check-in time.
    'policies' => [
        'flexible' => [
            'label' => 'Flexible',
            'tiers' => [
                ['hours_before_check_in' => 24, 'refund_percentage' => 100],
            ],
            'otherwise_refund_percentage' => 0,
        ],
        'moderate' => [
            'label' => 'Moderate',
            'tiers' => [
                ['hours_before_check_in' => 120, 'refund_percentage' => 100],
                ['hours_before_check_in' => 0, 'refund_percentage' => 50],
            ],
            'otherwise_refund_percentage' => 0,
        ],
        'strict' => [
            'label' => 'Strict',
            'tiers' => [
                ['hours_before_check_in' => 168, 'refund_percentage' => 50],
            ],
            'otherwise_refund_percentage' => 0,
        ],
    ],
];
