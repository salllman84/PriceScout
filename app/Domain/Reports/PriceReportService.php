<?php

namespace App\Domain\Reports;

use App\Domain\Reports\States\InvalidReportTransitionException;
use App\Domain\Reports\States\ReportStateFactory;
use App\Models\PriceReport;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CatalogNavigationService;
use Illuminate\Http\Request;

/**
 * Enforces legal State Machine transitions across shopper PriceReport tickets
 * while preserving resolution notes and writing immutable AuditLog records.
 */
class PriceReportService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function transition(
        PriceReport $report,
        string $targetStatus,
        User $actor,
        ?string $resolutionNotes = null,
        ?Request $request = null,
    ): PriceReport {
        $targetKey = strtolower(trim($targetStatus));
        $currentState = $report->state();

        ReportStateFactory::make($targetKey);

        if (! $currentState->canTransitionTo($targetKey)) {
            throw new InvalidReportTransitionException(
                fromState: $currentState->key(),
                toState: $targetKey,
            );
        }

        $before = [
            'status' => $currentState->key(),
            'resolved_by' => $report->resolved_by,
            'resolution_notes' => $report->resolution_notes,
        ];

        $updates = [
            'status' => $targetKey,
            'resolved_by' => $targetKey === PriceReport::STATUS_OPEN ? null : $actor->id,
            'resolved_at' => in_array($targetKey, [PriceReport::STATUS_RESOLVED, PriceReport::STATUS_DISMISSED], true)
                ? now()
                : null,
        ];

        if ($resolutionNotes !== null && trim($resolutionNotes) !== '') {
            $updates['resolution_notes'] = trim($resolutionNotes);
        }

        $report->update($updates);
        $report->refresh();
        CatalogNavigationService::clearCache();

        $this->auditLogger->log(
            actor: $actor,
            action: 'report.status_updated',
            target: $report,
            before: $before,
            after: [
                'status' => $report->status,
                'resolved_by' => $report->resolved_by,
                'resolution_notes' => $report->resolution_notes,
            ],
            request: $request,
        );

        return $report;
    }
}
