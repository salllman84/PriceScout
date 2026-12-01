<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

/**
 * Seeds the 12 approved target stores (11 Pakistani + Overclockers UK) with local store logo paths.
 */
class StoreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $stores = [
            [
                'name' => 'Czone',
                'slug' => 'czone',
                'base_url' => 'https://www.czone.com.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/czone.avif',
                'is_active' => true,
            ],
            [
                'name' => 'ZAH Computers',
                'slug' => 'zah-computers',
                'base_url' => 'https://zahcomputers.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/zah-computers.jpg',
                'is_active' => true,
            ],
            [
                'name' => 'JunaidTech',
                'slug' => 'junaidtech',
                'base_url' => 'https://junaidtech.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/junaidtech.avif',
                'is_active' => true,
            ],
            [
                'name' => 'RB Tech & Games',
                'slug' => 'rb-tech-games',
                'base_url' => 'https://rbtechngames.com',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/rb-tech-games.png',
                'is_active' => true,
            ],
            [
                'name' => 'Overclockers UK',
                'slug' => 'overclockers-uk',
                'base_url' => 'https://www.overclockers.co.uk',
                'currency' => 'GBP',
                'logo_path' => 'images/stores/overclockers-uk.png',
                'is_active' => true,
            ],
            [
                'name' => 'TechArc',
                'slug' => 'techarc',
                'base_url' => 'https://techarc.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/techarc.png',
                'is_active' => true,
            ],
            [
                'name' => 'EezePC',
                'slug' => 'eezepc',
                'base_url' => 'https://eezepc.com',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/eezepc.webp',
                'is_active' => true,
            ],
            [
                'name' => 'XcessoriesHub',
                'slug' => 'xcessorieshub',
                'base_url' => 'https://xcessorieshub.com',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/xcessorieshub.png',
                'is_active' => true,
            ],
            [
                'name' => 'PriceOye',
                'slug' => 'priceoye',
                'base_url' => 'https://priceoye.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/priceoye.png',
                'is_active' => true,
            ],
            [
                'name' => 'Mega.pk',
                'slug' => 'mega-pk',
                'base_url' => 'https://www.mega.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/mega-pk.png',
                'is_active' => true,
            ],
            [
                'name' => 'Paklap',
                'slug' => 'paklap',
                'base_url' => 'https://www.paklap.pk',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/paklap.png',
                'is_active' => true,
            ],
            [
                'name' => 'Shophive',
                'slug' => 'shophive',
                'base_url' => 'https://www.shophive.com',
                'currency' => 'PKR',
                'logo_path' => 'images/stores/shophive.ico',
                'is_active' => true,
            ],
        ];

        $now = now();
        $rows = array_map(fn (array $store): array => array_merge($store, [
            'created_at' => $now,
            'updated_at' => $now,
        ]), $stores);

        Store::upsert(
            $rows,
            ['slug'],
            ['name', 'base_url', 'currency', 'logo_path', 'is_active', 'updated_at']
        );
    }
}
