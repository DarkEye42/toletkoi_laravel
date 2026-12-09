<?php

return [
    'types' => [
        'boost' => [
            'label' => 'Boost',
            'flag_boost' => true,
            'flag_featured' => false,
            'durations' => [3 => 49, 7 => 99, 14 => 169, 30 => 299],
        ],
        'featured' => [
            'label' => 'Featured',
            'flag_boost' => false,
            'flag_featured' => true,
            'durations' => [7 => 149, 14 => 249, 30 => 449],
        ],
        'premium' => [
            'label' => 'Premium',
            'flag_boost' => true,
            'flag_featured' => true,
            'durations' => [7 => 299, 14 => 499, 30 => 799],
        ],
    ],
];
