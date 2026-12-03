<?php

namespace App\Domain\Commerce\Export;

use App\Models\DirectOrder;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Streams a courier-ready CSV manifest (TCS / Leopards / PostEx / Daewoo Cargo)
 * for filtered direct orders.
 */
class CourierDispatchCsvExporter implements OrderDocumentExporterInterface
{
    public function format(): string
    {
        return 'courier_csv';
    }

    public function contentType(): string
    {
        return 'text/csv; charset=UTF-8';
    }

    public function export(mixed $payload): Response
    {
        if (! $payload instanceof Collection) {
            throw new InvalidArgumentException('CourierDispatchCsvExporter requires a Collection of DirectOrder models.');
        }

        $filename = 'pricescout-courier-dispatch-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($payload): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Order Number',
                'Consignee Name',
                'Shop Name',
                'Phone',
                'City',
                'Address',
                'Items Summary',
                'Qty',
                'COD Amount PKR',
                'Payment Status',
                'Notes',
            ]);

            foreach ($payload as $order) {
                if (! $order instanceof DirectOrder) {
                    continue;
                }

                $order->loadMissing('items');
                $itemsSummary = $order->items
                    ->map(fn ($item): string => "{$item->sku_snapshot} x {$item->quantity}")
                    ->implode(' | ');
                $totalQty = (int) $order->items->sum('quantity');

                $codAmount = $order->payment_status === DirectOrder::PAYMENT_STATUS_PAID
                    ? 0
                    : ($order->payment_method === DirectOrder::PAYMENT_ADVANCE_PARTIAL && $order->payment_status === DirectOrder::PAYMENT_STATUS_PARTIAL
                        ? (int) round($order->total_pkr * 0.75)
                        : (int) $order->total_pkr);

                $notes = trim(implode(' | ', array_filter([
                    $order->customer_notes,
                    $order->internal_notes,
                ])));

                fputcsv($out, [
                    $this->sanitizeCsvCell($order->order_number),
                    $this->sanitizeCsvCell($order->customer_name),
                    $this->sanitizeCsvCell($order->shop_name ?: 'N/A'),
                    $this->sanitizeCsvCell($order->phone_whatsapp),
                    $this->sanitizeCsvCell($order->city),
                    $this->sanitizeCsvCell($order->shipping_address),
                    $this->sanitizeCsvCell($itemsSummary),
                    $totalQty,
                    $codAmount,
                    strtoupper((string) $order->payment_status),
                    $this->sanitizeCsvCell($notes !== '' ? $notes : 'N/A'),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => $this->contentType(),
        ]);
    }

    private function sanitizeCsvCell(?string $value): string
    {
        $text = trim((string) $value);
        if ($text !== '' && preg_match('/^[=+\-@]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
