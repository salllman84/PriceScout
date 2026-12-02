<?php

namespace App\Domain\Billing;

use Symfony\Component\HttpFoundation\Response;

/**
 * Polymorphic B2B billing statement exporter contract supporting CSV downloads,
 * print/PDF-ready HTML statements, or future accounting integrations.
 */
interface StatementExporterInterface
{
    public function format(): string;

    public function contentType(): string;

    public function export(PartnerStatementDto $statement): Response;
}
