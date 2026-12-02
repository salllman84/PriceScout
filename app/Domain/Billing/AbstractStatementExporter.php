<?php

namespace App\Domain\Billing;

/**
 * Shared base exporter encapsulating consistent invoice filename generation and currency formatting.
 */
abstract class AbstractStatementExporter implements StatementExporterInterface
{
    protected function buildFilename(PartnerStatementDto $statement, string $extension): string
    {
        return sprintf(
            'pricescout-statement-%s-%s-%s.%s',
            $statement->store->slug,
            $statement->range,
            $statement->generatedAt->format('Y-m-d'),
            $extension
        );
    }

    protected function formatPkr(float $amount): string
    {
        return 'Rs. '.number_format($amount, 2);
    }
}
