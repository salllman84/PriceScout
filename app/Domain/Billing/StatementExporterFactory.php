<?php

namespace App\Domain\Billing;

use InvalidArgumentException;

/**
 * Factory resolving the concrete StatementExporterInterface by output format.
 */
class StatementExporterFactory
{
    public function __construct(
        private readonly CsvPartnerStatementExporter $csvExporter,
        private readonly PrintableHtmlStatementExporter $htmlExporter,
    ) {}

    public function make(string $format): StatementExporterInterface
    {
        return match (strtolower(trim($format))) {
            'csv' => $this->csvExporter,
            'html', 'print', '' => $this->htmlExporter,
            default => throw new InvalidArgumentException("Unsupported statement export format: {$format}"),
        };
    }
}
