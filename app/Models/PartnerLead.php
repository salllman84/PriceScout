<?php

namespace App\Models;

use App\Domain\Partners\States\LeadStateFactory;
use App\Domain\Partners\States\LeadStateInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Represents a B2B store onboarding / CPC partnership inquiry governed by LeadStateInterface.
 */
class PartnerLead extends Model
{
    public const INTEREST_TYPES = [
        'store_listing' => 'Store Catalog Inclusion',
        'cpc_partnership' => 'Verified Partner + CPC Traffic',
        'sponsored_deals' => 'Featured & Sponsored Placements',
        'direct_feed' => 'Direct XML / JSON Product Feed',
    ];

    protected $fillable = [
        'store_name',
        'website_url',
        'contact_name',
        'contact_email',
        'contact_phone',
        'monthly_catalog_size',
        'interest_type',
        'notes',
        'status',
        'internal_notes',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'monthly_catalog_size' => 'integer',
        ];
    }

    public function state(): LeadStateInterface
    {
        return LeadStateFactory::make((string) ($this->status ?: 'new'));
    }

    public function interestLabel(): string
    {
        return self::INTEREST_TYPES[$this->interest_type] ?? ucfirst(str_replace('_', ' ', (string) $this->interest_type));
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
