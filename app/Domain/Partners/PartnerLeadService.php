<?php

namespace App\Domain\Partners;

use App\Domain\Partners\States\InvalidLeadTransitionException;
use App\Domain\Partners\States\LeadStateFactory;
use App\Models\PartnerLead;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/**
 * Enforces legal State Machine transitions across PartnerLead records with audit logging.
 */
class PartnerLeadService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Transition a merchant partner lead into $targetStatus after enforcing allowed state paths.
     */
    public function transition(
        PartnerLead $lead,
        string $targetStatus,
        User $actor,
        ?string $internalNotes = null,
        ?Request $request = null,
    ): PartnerLead {
        $targetKey = strtolower(trim($targetStatus));
        $currentState = $lead->state();

        // Validate target state exists via factory before validating path.
        LeadStateFactory::make($targetKey);

        if (! $currentState->canTransitionTo($targetKey)) {
            throw new InvalidLeadTransitionException(
                fromState: $currentState->key(),
                toState: $targetKey,
            );
        }

        $before = [
            'status' => $currentState->key(),
            'internal_notes' => $lead->internal_notes,
            'assigned_to' => $lead->assigned_to,
        ];

        $updates = [
            'status' => $targetKey,
            'assigned_to' => $lead->assigned_to ?? $actor->id,
        ];

        if ($internalNotes !== null) {
            $trimmed = trim($internalNotes);
            if ($trimmed !== '') {
                $updates['internal_notes'] = $trimmed;
            }
        }

        $lead->update($updates);
        $lead->refresh();

        $this->auditLogger->log(
            actor: $actor,
            action: 'partner_lead.transition',
            target: $lead,
            before: $before,
            after: [
                'status' => $lead->status,
                'internal_notes' => $lead->internal_notes,
                'assigned_to' => $lead->assigned_to,
            ],
            request: $request,
        );

        return $lead;
    }
}
