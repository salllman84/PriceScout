<?php

namespace Tests\Feature;

use App\Services\SearchQueryParser;
use Tests\TestCase;

class SearchQueryParserTest extends TestCase
{
    public function test_parses_natural_language_budget_phrases_and_category_nouns(): void
    {
        $parser = new SearchQueryParser();

        $headset = $parser->parse('headset under 5000');
        $this->assertSame('headsets', $headset['category']);
        $this->assertSame(5000.0, $headset['max_price']);
        $this->assertNull($headset['min_price']);
        $this->assertSame('', $headset['keywords']);
        $this->assertSame('Under Rs. 5,000', $headset['budget_label']);

        $mouseK = $parser->parse('mouse under 3k');
        $this->assertSame('mice', $mouseK['category']);
        $this->assertSame(3000.0, $mouseK['max_price']);

        $rsFormatted = $parser->parse('headset under Rs. 5,000');
        $this->assertSame('headsets', $rsFormatted['category']);
        $this->assertSame(5000.0, $rsFormatted['max_price']);

        $lessThan = $parser->parse('mouse less than 2500');
        $this->assertSame('mice', $lessThan['category']);
        $this->assertSame(2500.0, $lessThan['max_price']);

        $range = $parser->parse('keyboard between 3000 and 8000');
        $this->assertSame('keyboards', $range['category']);
        $this->assertSame(3000.0, $range['min_price']);
        $this->assertSame(8000.0, $range['max_price']);
        $this->assertSame('Rs. 3,000 – Rs. 8,000', $range['budget_label']);

        $branded = $parser->parse('Logitech headset under 5000');
        $this->assertSame('headsets', $branded['category']);
        $this->assertSame(5000.0, $branded['max_price']);
        $this->assertSame('Logitech', $branded['keywords']);
    }

    public function test_normal_product_models_with_numbers_are_not_treated_as_budgets(): void
    {
        $parser = new SearchQueryParser();

        $g502 = $parser->parse('Logitech G502');
        $this->assertNull($g502['category']);
        $this->assertNull($g502['min_price']);
        $this->assertNull($g502['max_price']);
        $this->assertSame('Logitech G502', $g502['keywords']);

        $combo = $parser->parse('keyboard mouse combo');
        $this->assertNull($combo['category']);
        $this->assertSame('keyboard mouse combo', $combo['keywords']);
    }
}
