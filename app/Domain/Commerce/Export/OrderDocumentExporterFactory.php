<?php

namespace App\Domain\Commerce\Export;

use App\Services\SiteSettingsService;
use InvalidArgumentException;

/**
 * Factory resolving concrete OrderDocumentExporterInterface implementations cleanly.
 */
class OrderDocumentExporterFactory
{
    public function __construct(
        private readonly SiteSettingsService $settings,
    ) {}

    public function make(string $format): OrderDocumentExporterInterface
    {
        return match (strtolower(trim($format))) {
            'html_invoice', 'html', 'invoice' => new PrintableWholesaleInvoiceExporter($this->settings),
            'courier_csv', 'csv' => new CourierDispatchCsvExporter(),
            default => throw new InvalidArgumentException("Unsupported order document export format: {$format}"),
        };
    }
}
