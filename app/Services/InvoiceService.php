<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

/** GST invoice and packing slip PDFs (laravel-dompdf). */
class InvoiceService
{
    public function ensureInvoice(Order $order): Invoice
    {
        if ($order->invoice) {
            return $order->invoice;
        }

        return DB::transaction(function () use ($order) {
            $year = now()->format('Y');
            $prefix = Setting::get('invoice_prefix', 'GOL-INV')."-{$year}-";
            $last = Invoice::where('invoice_number', 'like', $prefix.'%')->lockForUpdate()->max('invoice_number');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $invoice = $order->invoice()->create([
                'invoice_number' => $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
                'issued_at' => now(),
            ]);

            $order->setRelation('invoice', $invoice);

            return $invoice;
        });
    }

    public function invoicePdf(Order $order): string
    {
        $invoice = $this->ensureInvoice($order);

        return $this->render('pdf.invoice', $order, ['invoice' => $invoice]);
    }

    public function packingSlipPdf(Order $order): string
    {
        return $this->render('pdf.packing-slip', $order);
    }

    protected function render(string $view, Order $order, array $extra = []): string
    {
        $order->loadMissing(['items.personalizations', 'user']);

        return Pdf::loadView($view, [
            'order' => $order,
            'store' => [
                'name' => Setting::get('store_name'),
                'logo' => Setting::logoDataUri(),
                'tagline' => Setting::get('store_tagline'),
                'email' => Setting::get('store_email'),
                'phone' => Setting::get('store_phone'),
                'address' => Setting::get('store_address'),
                'gst' => Setting::get('gst_number'),
                'footer' => Setting::get('invoice_footer'),
                'gst_inclusive' => Setting::bool('gst_inclusive'),
            ],
            ...$extra,
        ])->setPaper('a4')->output();
    }
}
