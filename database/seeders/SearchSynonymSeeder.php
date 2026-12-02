<?php

namespace Database\Seeders;

use App\Domain\Search\SearchSynonymService;
use App\Models\SearchSynonym;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds baseline Pakistani tech search synonyms & common typos.
 */
class SearchSynonymSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $defaults = [
            ['term' => 'grafic card', 'replacement' => 'graphics card'],
            ['term' => 'vga', 'replacement' => 'gpu'],
            ['term' => 'handsfree', 'replacement' => 'earphones'],
            ['term' => 'mobail', 'replacement' => 'mobile'],
            ['term' => 'laptap', 'replacement' => 'laptop'],
            ['term' => 'ssd nvme', 'replacement' => 'nvme ssd'],
        ];

        $rows = array_map(fn (array $row): array => [
            'term' => $row['term'],
            'replacement' => $row['replacement'],
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], $defaults);

        SearchSynonym::query()->upsert($rows, ['term'], ['replacement', 'updated_at']);
        SearchSynonymService::clearCache();
    }
}
