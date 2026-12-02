<?php

namespace App\Domain\Billing;

use Symfony\Component\HttpFoundation\Response;

/**
 * Streams a downloadable CSV B2B CPC invoice summary and SKU-level click ledger.
 */
class CsvPartnerStatementExporter extends AbstractStatementExporter
{
    public function format(): string
    {
        return 'csv';
    }

    public function contentType(): string
    {
        return 'text/csv; charset=UTF-8';
    }

    public function export(PartnerStatementDto $statement): Response
    {
        $filename = $this->buildFilename($statement, 'csv');

        return response()->streamDownload(function () use ($statement): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, ['PriceScout B2B Partner CPC Billing Statement']);
            fputcsv($out, ['Store Name', $statement->store->name]);
            fputcsv($out, ['Store Slug', $statement->store->slug]);
            fputcsv($out, ['Partner Contact Email', $statement->store->partner_contact_email ?? 'N/A']);
            fputcsv($out, ['Billing Period', strtoupper($statement->range)]);
            fputcsv($out, ['Period Start', $statement->periodStart?->toDateTimeString() ?? 'All-Time']);
            fputcsv($out, ['Period End', $statement->periodEnd->toDateTimeString()]);
            fputcsv($out, ['Valid Billable Clicks', $statement->validBillableClicks]);
            fputcsv($out, ['Filtered Bot/Duplicate Clicks (Excluded)', $statement->filteredClicks]);
            fputcsv($out, ['Agreed CPC Rate (PKR)', number_format($statement->cpcRatePkr, 2, '.', '')]);
            fputcsv($out, ['Estimated Total Due (PKR)', number_format($statement->estimatedTotalPkr, 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, [
                'Listing ID',
                'Product / Listing Title',
                'Store Product URL',
                'Valid Billable Clicks',
                'Filtered Bot/Dup Clicks',
                'Line Subtotal (PKR)',
            ]);

            foreach ($statement->topSkus as $sku) {
                fputcsv($out, [
                    $sku['listing_id'],
                    $sku['title'],
                    $sku['product_url'],
                    $sku['billable_clicks'],
                    $sku['filtered_clicks'],
                    number_format($sku['line_total_pkr'], 2, '.', ''),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => $this->contentType(),
        ]);
    }
}
