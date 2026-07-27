<?php

namespace App\Services\ClientPortal;

use App\Models\Setting;

class ClientPortalSettings
{
    public const USD_RATE_KEY = 'client_portal.usd_uah_rate';

    public const INVOICE_TEMPLATE_KEY = 'client_portal.invoice_template';

    public function usdUahRate(int $projectId): float
    {
        $rate = Setting::getValue($projectId, self::USD_RATE_KEY, config('client_portal.default_usd_uah_rate', 45));

        return max(0.01, (float) $rate);
    }

    public function saveUsdUahRate(int $projectId, float $rate): void
    {
        Setting::setValue($projectId, self::USD_RATE_KEY, max(0.01, $rate));
    }

    public function invoiceTemplate(int $projectId): string
    {
        $stored = Setting::getValue($projectId, self::INVOICE_TEMPLATE_KEY);

        if (is_string($stored) && trim($stored) !== '') {
            return $stored;
        }

        return (string) view('pdf.client-invoice-template-default')->render();
    }

    public function saveInvoiceTemplate(int $projectId, string $html): void
    {
        Setting::setValue($projectId, self::INVOICE_TEMPLATE_KEY, $html);
    }

    /**
     * Format amount with dual currency: "23 400 грн (520 $)" when rate is set.
     * Contract currency is the primary stored amount.
     */
    public function formatDualAmount(int $projectId, float $amount, string $currency): string
    {
        $currency = strtoupper($currency);
        $rate = $this->usdUahRate($projectId);

        if ($currency === 'USD') {
            $uah = round($amount * $rate);
            $usd = $amount;

            return number_format($uah, 0, '.', ' ').' грн ('.number_format($usd, 0, '.', ' ').' $)';
        }

        if ($currency === 'UAH') {
            $uah = $amount;
            $usd = $rate > 0 ? round($amount / $rate) : 0;

            return number_format($uah, 0, '.', ' ').' грн ('.number_format($usd, 0, '.', ' ').' $)';
        }

        $symbol = config('client_bot.currency_symbols.'.$currency, $currency);

        return number_format($amount, 0, '.', ' ').' '.$symbol;
    }

    /** Convert amount to USD for display helpers. */
    public function toUsd(int $projectId, float $amount, string $currency): float
    {
        $currency = strtoupper($currency);
        $rate = $this->usdUahRate($projectId);

        return match ($currency) {
            'USD' => $amount,
            'UAH' => $rate > 0 ? $amount / $rate : 0,
            default => $amount,
        };
    }

    public function toUah(int $projectId, float $amount, string $currency): float
    {
        $currency = strtoupper($currency);
        $rate = $this->usdUahRate($projectId);

        return match ($currency) {
            'UAH' => $amount,
            'USD' => $amount * $rate,
            default => $amount,
        };
    }
}
