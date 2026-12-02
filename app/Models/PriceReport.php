<?php

namespace App\Models;

use App\Domain\Reports\States\ReportStateFactory;
use App\Domain\Reports\States\ReportStateInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Shopper-submitted report flagging wrong prices, broken links, or mismatched products.
 */
class PriceReport extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    /**
     * Supported report issue categories shown in the public report modal.
     *
     * @var array<string, string>
     */
    public const ISSUE_TYPES = [
        'wrong_price' => 'Wrong price listed',
        'out_of_stock' => 'Out of stock on store site',
        'broken_link' => 'Broken / 404 store link',
        'wrong_product' => 'Wrong product matched',
        'other' => 'Other issue',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'store_listing_id',
        'issue_type',
        'details',
        'merchant_response',
        'merchant_responded_at',
        'resolution_notes',
        'reporter_ip',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
            'merchant_responded_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(StoreListing::class, 'store_listing_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function state(): ReportStateInterface
    {
        return ReportStateFactory::make((string) ($this->status ?: self::STATUS_OPEN));
    }

    public function issueLabel(): string
    {
        return self::ISSUE_TYPES[$this->issue_type] ?? ucfirst(str_replace('_', ' ', (string) $this->issue_type));
    }
}
