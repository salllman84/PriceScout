<?php

namespace App\Domain\Reports\States;

abstract class AbstractReportState implements ReportStateInterface
{
    public function canTransitionTo(string $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
