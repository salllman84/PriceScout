<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Registered outbound webhook subscriber notified asynchronously on operational events.
 */
class WebhookEndpoint extends Model
{
    public const PROVIDER_GENERIC_JSON = 'generic_json';

    public const PROVIDER_DISCORD = 'discord';

    public const PROVIDER_SLACK = 'slack';

    public const PROVIDER_TELEGRAM = 'telegram';

    /**
     * @var array<string, string>
     */
    public const PROVIDERS = [
        self::PROVIDER_GENERIC_JSON => 'Generic Signed JSON',
        self::PROVIDER_DISCORD => 'Discord Webhook',
        self::PROVIDER_SLACK => 'Slack Incoming Webhook',
        self::PROVIDER_TELEGRAM => 'Telegram Bot API (sendMessage)',
    ];

    /**
     * @var array<string, string>
     */
    public const SUPPORTED_EVENTS = [
        'scraper.failed' => 'Scraper Failed',
        'scraper.partial' => 'Scraper Partial Failure',
        'report.created' => 'New Shopper Price Report',
        'partner_lead.created' => 'New B2B Partner Lead',
        'price.alert_triggered' => 'Shopper Price Drop Alert Triggered',
        'order.placed' => 'Direct Cable Order Placed',
        'stock.low_threshold' => 'Cable Stock Reached Low Threshold',
    ];

    protected $fillable = [
        'name',
        'provider',
        'url',
        'secret',
        'events',
        'is_active',
        'last_triggered_at',
        'last_status_code',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'last_triggered_at' => 'datetime',
            'last_status_code' => 'integer',
        ];
    }
}
