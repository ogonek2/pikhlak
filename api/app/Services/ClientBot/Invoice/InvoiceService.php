<?php

namespace App\Services\ClientBot\Invoice;

use App\Models\RentalClient;
use App\Models\RentalClientInvoice;
use App\Models\RentalClientPayment;
use App\Services\ClientPortal\ClientPortalSettings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class InvoiceService
{
    public function __construct(
        private readonly LiqPayGateway $liqpay,
        private readonly QrCodeGenerator $qr,
        private readonly ClientPortalSettings $settings,
    ) {}

    public function issueForPayment(RentalClient $client, RentalClientPayment $payment): RentalClientInvoice
    {
        $existing = RentalClientInvoice::query()
            ->where('rental_client_payment_id', $payment->id)
            ->where('status', '!=', 'cancelled')
            ->first();

        if ($existing) {
            return $existing;
        }

        $contract = $client->activeContract();
        $currency = $contract?->currency ?? 'UAH';
        $paymentUrl = $this->liqpay->buildPaymentUrl($payment);
        $invoiceNumber = 'INV-'.now()->format('Ym').'-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT);

        $qrRelative = $this->qr->generate($paymentUrl, $invoiceNumber.'.png');
        $pdfRelative = $this->renderPdf($client, $payment, $invoiceNumber, $currency, $paymentUrl, $qrRelative);

        return RentalClientInvoice::query()->create([
            'rental_client_id' => $client->id,
            'rental_client_payment_id' => $payment->id,
            'invoice_number' => $invoiceNumber,
            'amount' => $payment->amount,
            'currency' => $currency,
            'pdf_path' => $pdfRelative,
            'qr_path' => $qrRelative,
            'payment_url' => $paymentUrl,
            'status' => 'issued',
            'issued_at' => now(),
        ]);
    }

    private function renderPdf(
        RentalClient $client,
        RentalClientPayment $payment,
        string $invoiceNumber,
        string $currency,
        string $paymentUrl,
        string $qrRelative,
    ): string {
        $relative = 'invoices/pdf/'.$invoiceNumber.'.pdf';
        $absolute = Storage::disk('local')->path($relative);
        $dir = dirname($absolute);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $vehicle = $client->currentVehicle();
        $vehicleLabel = $vehicle ? trim($vehicle->make.' '.$vehicle->model) : '—';
        $dual = $this->settings->formatDualAmount((int) $client->project_id, (float) $payment->amount, $currency);
        $symbol = config('client_bot.currency_symbols.'.$currency, $currency);
        $amountPlain = number_format((float) $payment->amount, 2, '.', ' ').' '.$symbol;

        $template = $this->settings->invoiceTemplate((int) $client->project_id);
        $html = strtr($template, [
            '{{client_name}}' => e($client->full_name),
            '{{vehicle}}' => e($vehicleLabel),
            '{{invoice_number}}' => e($invoiceNumber),
            '{{due_date}}' => e($payment->due_date?->format('d.m.Y') ?? '—'),
            '{{amount}}' => e($amountPlain),
            '{{amount_dual}}' => e($dual),
            '{{payment_url}}' => e($paymentUrl),
            '{{date}}' => now()->format('d.m.Y'),
        ]);

        // Fallback to blade view if template empty
        if (trim(strip_tags($html)) === '') {
            $pdf = Pdf::loadView('pdf.client-invoice', [
                'client' => $client,
                'payment' => $payment,
                'invoiceNumber' => $invoiceNumber,
                'currency' => $currency,
                'symbol' => $symbol,
                'paymentUrl' => $paymentUrl,
                'vehicleLabel' => $vehicleLabel,
                'qrAbsolute' => Storage::disk('local')->path($qrRelative),
            ]);
        } else {
            $pdf = Pdf::loadHTML($html);
        }

        file_put_contents($absolute, $pdf->output());

        return $relative;
    }

    public function absolutePath(?string $relative): ?string
    {
        if (! $relative) {
            return null;
        }

        return Storage::disk('local')->path($relative);
    }
}
