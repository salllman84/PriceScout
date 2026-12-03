<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * First-party wholesale bulk, hybrid retail, or sample-pack order placed without login.
 */
class DirectOrder extends Model
{
    public const TYPE_WHOLESALE = 'wholesale';

    public const TYPE_RETAIL = 'retail';

    public const TYPE_SAMPLE_PACK = 'sample_pack';

    public const PAYMENT_COD = 'cod';

    public const PAYMENT_BANK_TRANSFER = 'bank_transfer';

    public const PAYMENT_ADVANCE_PARTIAL = 'advance_partial';

    /**
     * @var array<string, string>
     */
    public const PAYMENT_METHODS = [
        self::PAYMENT_COD => 'Cash on Delivery (COD)',
        self::PAYMENT_BANK_TRANSFER => 'Bank Transfer (IBFT / Meezan)',
        self::PAYMENT_ADVANCE_PARTIAL => '25% Advance + Balance on Delivery',
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_PACKED = 'packed';

    public const STATUS_DISPATCHED = 'dispatched';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pending Confirmation',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_PACKED => 'Packed at Warehouse',
        self::STATUS_DISPATCHED => 'Dispatched with Courier',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected $fillable = [
        'order_number',
        'order_type',
        'customer_name',
        'shop_name',
        'phone_whatsapp',
        'city',
        'shipping_address',
        'subtotal_pkr',
        'shipping_fee_pkr',
        'total_pkr',
        'payment_method',
        'payment_status',
        'status',
        'tracking_number',
        'courier_name',
        'customer_notes',
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_pkr' => 'integer',
            'shipping_fee_pkr' => 'integer',
            'total_pkr' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(DirectOrderItem::class);
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
