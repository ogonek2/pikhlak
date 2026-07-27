<?php

namespace App\Services\ClientBot;

use App\Models\RentalClient;
use App\Models\RentalClientInsurance;
use App\Models\RentalClientMaintenance;
use App\Services\ClientBot\Invoice\InvoiceService;
use App\Services\ClientPortal\ClientPortalSettings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ClientSelfServiceService
{
    public function __construct(
        private readonly ClientPortalSettings $fx,
        private readonly ClientBotMessageService $messages,
        private readonly InvoiceService $invoices,
    ) {}

    public function commandReply(RentalClient $client, string $command): ?string
    {
        return match ($command) {
            'cmd_balance', 'balance' => $this->balanceReply($client),
            'cmd_payment', 'next_payment' => $this->nextPaymentReply($client),
            'cmd_service', 'next_service' => $this->nextServiceReply($client),
            'cmd_insurance', 'insurance' => $this->insuranceReply($client),
            'cmd_car', 'car' => $this->carReply($client),
            'cmd_payments', 'payments' => $this->paymentsScheduleReply($client),
            default => null,
        };
    }

    /**
     * @return array{text: string, actions?: array<int, array<string, mixed>>}|null
     */
    public function commandPayload(RentalClient $client, string $command, int $chatId): ?array
    {
        if ($command === 'cmd_invoice') {
            return $this->invoicePayload($client, $chatId);
        }

        $text = $this->commandReply($client, $command);

        return $text ? ['text' => $text] : null;
    }

    public function reply(RentalClient $client, string $text): ?string
    {
        $normalized = Str::lower(trim($text));

        if ($this->matches($normalized, 'balance')) {
            return $this->balanceReply($client);
        }

        if ($this->matches($normalized, 'next_payment')) {
            return $this->nextPaymentReply($client);
        }

        if ($this->matches($normalized, 'next_service')) {
            return $this->nextServiceReply($client);
        }

        if ($this->matches($normalized, 'insurance')) {
            return $this->insuranceReply($client);
        }

        if ($this->matches($normalized, 'car')) {
            return $this->carReply($client);
        }

        if ($this->matches($normalized, 'invoice')) {
            return null; // handled via commandPayload
        }

        return null;
    }

    private function matches(string $text, string $group): bool
    {
        foreach (config('client_bot.self_service_phrases.'.$group, []) as $phrase) {
            if (str_contains($text, Str::lower($phrase))) {
                return true;
            }
        }

        return false;
    }

    private function balanceReply(RentalClient $client): string
    {
        if (! $this->messages->isBuyout($client)) {
            return $this->rentInfoReply($client);
        }

        $remainingCount = $client->pendingScheduleCount();
        $next = $client->nextSchedulePayment();
        $lines = [
            'Залишок платежів: <b>'.$remainingCount.'</b>.',
        ];

        if ($next) {
            $lines[] = 'Дата наступного платежу: <b>'.$next->due_date->format('d.m.Y').'</b>.';
            $lines[] = 'Сума платежу: <b>'.$this->dualAmount($client, (float) $next->amount).'</b>';
        }

        return implode("\n", $lines);
    }

    private function nextPaymentReply(RentalClient $client): string
    {
        $next = $client->nextSchedulePayment();
        if (! $next) {
            return 'Найближчих платежів не знайдено.';
        }

        return 'Дата наступного платежу: <b>'.$next->due_date->format('d.m.Y')."</b>.\n"
            .'Сума платежу: <b>'.$this->dualAmount($client, (float) $next->amount).'</b>';
    }

    private function rentInfoReply(RentalClient $client): string
    {
        $next = $client->nextSchedulePayment();
        if (! $next) {
            return 'Найближчих платежів не знайдено.';
        }

        return 'Дата наступного платежу: <b>'.$next->due_date->format('d.m.Y')."</b>.\n"
            .'Сума платежу: <b>'.$this->dualAmount($client, (float) $next->amount).'</b>';
    }

    private function nextServiceReply(RentalClient $client): string
    {
        $contract = $client->activeContract();
        $query = RentalClientMaintenance::query()
            ->where('rental_client_id', $client->id)
            ->whereIn('status', ['planned', 'scheduled'])
            ->where('scheduled_at', '>=', now()->startOfDay());

        if ($contract?->rental_client_vehicle_id) {
            $query->where(function ($q) use ($contract) {
                $q->where('rental_client_vehicle_id', $contract->rental_client_vehicle_id)
                    ->orWhereNull('rental_client_vehicle_id');
            });
        }

        $service = $query->orderBy('scheduled_at')->first();

        if (! $service) {
            return 'Заплановане ТО не знайдено.';
        }

        $vehicle = $service->vehicle ?? $client->currentVehicle();
        $car = $vehicle ? trim($vehicle->make.' '.$vehicle->model) : 'автомобіль';

        return "Наступне обслуговування (<b>{$service->title}</b>) для {$car}: "
            .'<b>'.$service->scheduled_at?->format('d.m.Y').'</b>';
    }

    private function insuranceReply(RentalClient $client): string
    {
        $insurance = RentalClientInsurance::query()
            ->where('rental_client_id', $client->id)
            ->where('valid_until', '>=', now()->startOfDay())
            ->orderBy('valid_until')
            ->first();

        if (! $insurance) {
            return 'Активний страховий поліс не знайдено.';
        }

        return "Страховка <b>{$insurance->provider}</b> діє до "
            .'<b>'.$insurance->valid_until?->format('d.m.Y').'</b>';
    }

    private function carReply(RentalClient $client): string
    {
        $vehicle = $client->currentVehicle();
        if (! $vehicle) {
            return 'У договорі поки не вказано автомобіль.';
        }

        $lines = ['Ваш автомобіль: <b>'.$vehicle->title().'</b>'];
        if ($vehicle->plate_number) {
            $lines[] = 'Держномер: <b>'.$vehicle->plate_number.'</b>';
        }

        return implode("\n", $lines);
    }

    private function paymentsScheduleReply(RentalClient $client): string
    {
        $payments = $client->schedulePaymentsQuery()
            ->whereIn('status', ['pending', 'overdue'])
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        if ($payments->isEmpty()) {
            return 'У графіку немає майбутніх платежів.';
        }

        $lines = ['Найближчі платежі за графіком:'];

        foreach ($payments as $payment) {
            $status = $payment->status === 'overdue' ? ' (прострочено)' : '';
            $lines[] = '• <b>'.$payment->due_date->format('d.m.Y').'</b> — '
                .$this->dualAmount($client, (float) $payment->amount).$status;
        }

        return implode("\n", $lines);
    }

    /** @return array{text: string, actions: array<int, array<string, mixed>>} */
    private function invoicePayload(RentalClient $client, int $chatId): array
    {
        $next = $client->nextSchedulePayment();
        if (! $next) {
            return [
                'text' => 'Немає платежу для формування рахунку.',
                'actions' => [],
            ];
        }

        try {
            $invoice = $this->invoices->issueForPayment($client, $next);
            $pdf = $this->invoices->absolutePath($invoice->pdf_path);
            $actions = [];
            if ($pdf) {
                $actions[] = [
                    'type' => 'send_media',
                    'chat_id' => $chatId,
                    'media' => [[
                        'type' => 'document',
                        'file_path' => $pdf,
                        'caption' => 'Рахунок '.$invoice->invoice_number,
                    ]],
                ];
            }

            return [
                'text' => "Рахунок сформовано.\n"
                    .'Дата наступного платежу: <b>'.$next->due_date->format('d.m.Y')."</b>.\n"
                    .'Сума платежу: <b>'.$this->dualAmount($client, (float) $next->amount).'</b>',
                'actions' => $actions,
            ];
        } catch (\Throwable $e) {
            Log::warning('Client bot invoice failed', ['error' => $e->getMessage()]);

            return [
                'text' => 'Не вдалося сформувати рахунок. Зверніться до менеджера.',
                'actions' => [],
            ];
        }
    }

    private function dualAmount(RentalClient $client, float $amount): string
    {
        $contract = $client->activeContract();
        $currency = $contract?->currency ?? 'USD';

        return $this->fx->formatDualAmount((int) $client->project_id, $amount, $currency);
    }
}
