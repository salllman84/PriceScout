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

    /*
    |--------------------------------------------------------------------------
    | Curated Programmatic SEO Budget Landing Pages
    |--------------------------------------------------------------------------
    */
    'budget_pages' => [
        ['department' => 'mobiles', 'category' => null, 'budget' => 30000],
        ['department' => 'mobiles', 'category' => null, 'budget' => 50000],
        ['department' => 'mobiles', 'category' => null, 'budget' => 100000],
        ['department' => 'laptops', 'category' => null, 'budget' => 100000],
        ['department' => 'laptops', 'category' => null, 'budget' => 150000],
        ['department' => 'laptops', 'category' => null, 'budget' => 250000],
        ['department' => 'tablets', 'category' => null, 'budget' => 50000],
        ['department' => 'tablets', 'category' => null, 'budget' => 80000],
        ['department' => 'pc-components', 'category' => null, 'budget' => 50000],
        ['department' => 'pc-components', 'category' => 'gpus', 'budget' => 100000],
        ['department' => 'pc-components', 'category' => 'monitors', 'budget' => 50000],
        ['department' => 'pc-components', 'category' => 'ssds', 'budget' => 20000],
        ['department' => 'accessories', 'category' => null, 'budget' => 5000],
        ['department' => 'accessories', 'category' => 'headsets', 'budget' => 5000],
        ['department' => 'accessories', 'category' => 'mice', 'budget' => 3000],
        ['department' => 'accessories', 'category' => 'keyboards', 'budget' => 5000],
    ],
];
