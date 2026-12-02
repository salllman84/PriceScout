<?php

namespace App\Domain\Partners\States;

use InvalidArgumentException;

/**
 * Resolves persisted partner_leads.status strings into polymorphic LeadStateInterface instances.
 */
final class LeadStateFactory
{
    /**
     * @var array<string, class-string<LeadStateInterface>>
     */
    private const STATE_MAP = [
        'new' => NewLeadState::class,
        'contacted' => ContactedLeadState::class,
        'onboarding' => OnboardingLeadState::class,
        'active' => ActivePartnerState::class,
        'declined' => DeclinedLeadState::class,
    ];

    public static function make(string $status): LeadStateInterface
    {
        $key = strtolower(trim($status));
        if (! isset(self::STATE_MAP[$key])) {
            throw new InvalidArgumentException("Unknown partner lead state: {$status}");
        }

        $class = self::STATE_MAP[$key];

        return new $class();
    }

    /**
     * @return list<LeadStateInterface>
     */
    public static function allStates(): array
    {
        return array_map(
            fn (string $class): LeadStateInterface => new $class(),
            array_values(self::STATE_MAP)
        );
    }
}
