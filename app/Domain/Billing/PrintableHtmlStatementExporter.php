<?php

namespace App\Domain\Billing;

use Symfony\Component\HttpFoundation\Response;

/**
 * Renders a print/PDF-ready HTML partner billing statement with PriceScout branding
 * and auditable valid vs. filtered bot click transparency.
 */
class PrintableHtmlStatementExporter extends AbstractStatementExporter
{
    public function format(): string
    {
        return 'html';
    }

    public function contentType(): string
    {
        return 'text/html; charset=UTF-8';
    }

    public function export(PartnerStatementDto $statement): Response
    {
        return response()
            ->view('admin.billing.statement', [
                'statement' => $statement,
                'store' => $statement->store,
            ])
            ->header('Content-Type', $this->contentType());
    }
}
