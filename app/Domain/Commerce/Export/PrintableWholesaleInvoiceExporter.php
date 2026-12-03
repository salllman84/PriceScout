<?php

namespace App\Domain\Commerce\Export;

use App\Models\DirectOrder;
use App\Services\SiteSettingsService;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders a print/PDF-ready B2B Wholesale & Direct Invoice HTML view.
 */
class PrintableWholesaleInvoiceExporter implements OrderDocumentExporterInterface
{
    public function __construct(
        private readonly SiteSettingsService $settings,
    ) {}

    public function format(): string
    {
        return 'html_invoice';
    }

    public function contentType(): string
    {
        return 'text/html; charset=UTF-8';
    }

    public function export(mixed $payload): Response
    {
        if (! $payload instanceof DirectOrder) {
            throw new InvalidArgumentException('PrintableWholesaleInvoiceExporter requires a DirectOrder instance.');
        }

        $payload->loadMissing('items.product');

        return response()->view('admin.commerce.invoice', [
            'order' => $payload,
            'bankDetails' => $this->settings->commerceBankDetails(),
            'whatsappNumber' => $this->settings->commerceWhatsappNumber(),
        ]);
    }
}
