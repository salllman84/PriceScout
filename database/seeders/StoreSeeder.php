<?php

namespace Database\Seeders;

use App\Models\Store;
use Illuminate\Database\Seeder;

/**
 * Seeds the 5 approved target stores (4 Pakistani + 1 international).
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
                'is_active' => true,
            ],
            [
                'name' => 'ZAH Computers',
                'slug' => 'zah-computers',
                'base_url' => 'https://zahcomputers.pk',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'JunaidTech',
                'slug' => 'junaidtech',
                'base_url' => 'https://junaidtech.pk',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'RB Tech & Games',
                'slug' => 'rb-tech-games',
                'base_url' => 'https://rbtechngames.com',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'Overclockers UK',
                'slug' => 'overclockers-uk',
                'base_url' => 'https://www.overclockers.co.uk',
                'currency' => 'GBP',
                'is_active' => true,
            ],
            [
                'name' => 'TechArc',
                'slug' => 'techarc',
                'base_url' => 'https://techarc.pk',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'EezePC',
                'slug' => 'eezepc',
                'base_url' => 'https://eezepc.com',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'XcessoriesHub',
                'slug' => 'xcessorieshub',
                'base_url' => 'https://xcessorieshub.com',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'PriceOye',
                'slug' => 'priceoye',
                'base_url' => 'https://priceoye.pk',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'Mega.pk',
                'slug' => 'mega-pk',
                'base_url' => 'https://www.mega.pk',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'Paklap',
                'slug' => 'paklap',
                'base_url' => 'https://www.paklap.pk',
                'currency' => 'PKR',
                'is_active' => true,
            ],
            [
                'name' => 'Shophive',
                'slug' => 'shophive',
                'base_url' => 'https://www.shophive.com',
                'currency' => 'PKR',
                'is_active' => true,
            ],
        ];

        foreach ($stores as $store) {
            Store::updateOrCreate(
                ['slug' => $store['slug']],
                $store
            );
        }
    }
}
