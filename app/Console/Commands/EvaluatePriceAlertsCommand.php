<?php

namespace App\Console\Commands;

use App\Domain\Alerts\PriceAlertEvaluatorService;
use Illuminate\Console\Command;

class EvaluatePriceAlertsCommand extends Command
{
    protected $signature = 'pricescout:evaluate-alerts';

    protected $description = 'Evaluate active zero-account target-price alerts and send price drop emails in batch';

    public function handle(PriceAlertEvaluatorService $evaluator): int
    {
        $summary = $evaluator->evaluate();

        $this->info(sprintf(
            'Checked %d matching alert(s): %d triggered, %d transport error(s).',
            $summary['checked'],
            $summary['triggered'],
            $summary['errors']
        ));

        return self::SUCCESS;
    }
}
