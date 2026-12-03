<?php

namespace App\Domain\Commerce\Export;

use Symfony\Component\HttpFoundation\Response;

/**
 * Polymorphic contract for rendering wholesale invoices and courier dispatch sheets.
 */
interface OrderDocumentExporterInterface
{
    public function format(): string;

    public function contentType(): string;

    public function export(mixed $payload): Response;
}
