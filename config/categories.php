<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Top-Level Departments
    |--------------------------------------------------------------------------
    */
    'departments' => [
        'pc-components' => [
            'label' => 'PC Components',
            'categories' => ['cpus', 'gpus', 'ram', 'ssds', 'motherboards', 'psus', 'cases', 'coolers', 'monitors'],
        ],
        'laptops' => [
            'label' => 'Laptops',
            'categories' => ['laptops'],
        ],
        'mobiles' => [
            'label' => 'Mobile Phones',
            'categories' => ['mobiles'],
        ],
        'tablets' => [
            'label' => 'Tablets',
            'categories' => ['tablets'],
        ],
        'accessories' => [
            'label' => 'Accessories',
            'categories' => [
                'keyboards', 'mice', 'headsets', 'mousepads', 'controllers',
                'webcams', 'microphones', 'speakers', 'laptop-accessories',
                'mobile-accessories', 'cables-hubs',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Canonical Categories (2-Level Taxonomy)
    |--------------------------------------------------------------------------
    */
    'items' => [
        // PC Components
        'cpus' => [
            'label' => 'Processors (CPUs)',
            'department' => 'pc-components',
        ],
        'gpus' => [
            'label' => 'Graphics Cards',
            'department' => 'pc-components',
        ],
        'ram' => [
            'label' => 'RAM / Memory',
            'department' => 'pc-components',
        ],
        'ssds' => [
            'label' => 'SSDs & Storage',
            'department' => 'pc-components',
        ],
        'motherboards' => [
            'label' => 'Motherboards',
            'department' => 'pc-components',
        ],
        'psus' => [
            'label' => 'Power Supplies',
            'department' => 'pc-components',
        ],
        'cases' => [
            'label' => 'PC Cases',
            'department' => 'pc-components',
        ],
        'coolers' => [
            'label' => 'CPU Coolers',
            'department' => 'pc-components',
        ],
        'monitors' => [
            'label' => 'Monitors',
            'department' => 'pc-components',
        ],

        // Laptops
        'laptops' => [
            'label' => 'Laptops',
            'department' => 'laptops',
        ],

        // Mobiles
        'mobiles' => [
            'label' => 'Mobile Phones',
            'department' => 'mobiles',
        ],

        // Tablets
        'tablets' => [
            'label' => 'Tablets',
            'department' => 'tablets',
        ],

        // Accessories
        'keyboards' => [
            'label' => 'Keyboards',
            'department' => 'accessories',
        ],
        'mice' => [
            'label' => 'Mice',
            'department' => 'accessories',
        ],
        'headsets' => [
            'label' => 'Headsets',
            'department' => 'accessories',
        ],
        'mousepads' => [
            'label' => 'Mousepads',
            'department' => 'accessories',
        ],
        'controllers' => [
            'label' => 'Controllers',
            'department' => 'accessories',
        ],
        'webcams' => [
            'label' => 'Webcams',
            'department' => 'accessories',
        ],
        'microphones' => [
            'label' => 'Microphones',
            'department' => 'accessories',
        ],
        'speakers' => [
            'label' => 'Speakers',
            'department' => 'accessories',
        ],
        'laptop-accessories' => [
            'label' => 'Laptop Accessories',
            'department' => 'accessories',
        ],
        'mobile-accessories' => [
            'label' => 'Mobile Accessories',
            'department' => 'accessories',
        ],
        'cables-hubs' => [
            'label' => 'Cables & Hubs',
            'department' => 'accessories',
        ],
    ],
];
