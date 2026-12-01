<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a canonical computer accessory grouped by brand and model number.
 */
class Product extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'normalized_title',
        'brand',
        'model_number',
        'category',
        'image_url',
    ];

    /**
     * Get all store listings grouped under this canonical product.
     */
    public function listings(): HasMany
    {
        return $this->hasMany(StoreListing::class);
    }

    /**
     * Format a clean, human-readable display title from normalized_title,
     * preserving brand and model casing.
     */
    public function displayTitle(): string
    {
        $title = trim($this->normalized_title);
        if ($title === '') {
            return trim(($this->brand ?? '').' '.($this->model_number ?? ''));
        }

        $acronyms = [
            'a4tech' => 'A4Tech',
            'asus' => 'ASUS',
            'mchose' => 'MCHOSE',
            'ajazz' => 'AJAZZ',
            'ugreen' => 'UGREEN',
            'jbl' => 'JBL',
            'msi' => 'MSI',
            'hp' => 'HP',
            'hyte' => 'HYTE',
            'hoco' => 'HOCO',
            'ocuk' => 'OcUK',
            'cca' => 'CCA',
            'atk' => 'ATK',
            'tanchjim' => 'TANCHJIM',
            'gamiac' => 'GAMIAC',
            'clipper' => 'CLIPPER',
            'hyperx' => 'HyperX',
            'steelseries' => 'SteelSeries',
            'gravastar' => 'GravaStar',
            'usb' => 'USB',
            'rgb' => 'RGB',
            'tkl' => 'TKL',
            'anc' => 'ANC',
            'dpi' => 'DPI',
            'led' => 'LED',
            'tft' => 'TFT',
            'pbt' => 'PBT',
            'he' => 'HE',
            'pro' => 'Pro',
            'max' => 'Max',
            'v2' => 'V2',
            'v3' => 'V3',
            'v4' => 'V4',
            'ii' => 'II',
            'iii' => 'III',
            '3.5mm' => '3.5mm',
        ];

        $modelTokens = $this->model_number
            ? array_flip(array_map('strtolower', explode(' ', $this->model_number)))
            : [];

        $words = preg_split('/\s+/', $title) ?: [];
        $formatted = array_map(function (string $word) use ($acronyms, $modelTokens): string {
            $lower = strtolower($word);

            if (isset($acronyms[$lower])) {
                return $acronyms[$lower];
            }

            $compact = str_replace('-', '', $lower);
            if (isset($modelTokens[$lower]) || isset($modelTokens[$compact]) || preg_match('/^[a-z]*\d+[a-z\d-]*$/i', $word) === 1) {
                return strtoupper($word);
            }

            return ucfirst($lower);
        }, $words);

        return implode(' ', $formatted);
    }
}
