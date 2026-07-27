<?php

namespace App\Services\ClientBot;

use App\Models\RentalClient;
use App\Models\RentalClientInsurance;
use App\Models\RentalClientMaintenance;

/**
 * Снимок данных одного клиента аренды — единственный источник правды для ИИ клиентского бота.
 * Только общие суммы и график rent (без депозита, ТО-баланса, разбивки бухгалтерии).
 */
class ClientAiContextBuilder
{
    public function build(RentalClient $client): string
    {
        $client->loadMissing([
            'phones',
            'vehicles',
            'contracts.vehicle',
            'maintenances.vehicle',
            'insurances',
        ]);

        $contract = $client->activeContract();
        $vehicle = $client->currentVehicle();
        $currency = $contract?->currency ?? 'UAH';
        $symbol = config('client_bot.currency_symbols.'.$currency, 'грн');

        $lines = [
            '=== Данные клиента (только этот клиент) ===',
            'Имя: '.$client->full_name,
            'Статус: '.($client->status ?? 'active'),
            'Тип договора: '.($contract?->isBuyout() ? 'аренда с выкупом' : 'аренда'),
        ];

        if ($client->phones->isNotEmpty()) {
            $lines[] = 'Телефоны: '.$client->phones->pluck('phone')->implode(', ');
        }

        if ($vehicle) {
            $lines[] = 'Автомобиль: '.$vehicle->title()
                .($vehicle->plate_number ? ' (госномер: '.$vehicle->plate_number.')' : '');
            if ($vehicle->mileage) {
                $lines[] = 'Пробег: '.$vehicle->mileage;
            }
        } else {
            $lines[] = 'Автомобиль: не указан в договоре';
        }

        if ($contract) {
            $lines[] = 'Договор №: '.$contract->contract_number;
            $lines[] = 'Период аренды: '
                .($contract->rent_start?->format('d.m.Y') ?? '—')
                .' — '
                .($contract->rent_end?->format('d.m.Y') ?? '—');
            if ($contract->total_amount) {
                $lines[] = 'Сумма договора: '
                    .$this->money((float) $contract->total_amount, $symbol);
            }
            if ($contract->first_payment) {
                $lines[] = 'Первый взнос: '
                    .$this->money((float) $contract->first_payment, $symbol);
            }
            if ($contract->monthly_amount) {
                $lines[] = 'Платёж за период: '
                    .$this->money((float) $contract->monthly_amount, $symbol);
            }
            $lines[] = 'Остаток к оплате: '
                .$this->money($client->remainingScheduleAmount(), $symbol);
            $lines[] = 'Осталось платежей по графику: '.$client->pendingScheduleCount();
        } else {
            $lines[] = 'Активный договор: не найден';
        }

        $lines[] = '';
        $lines[] = $this->formatPayments($client, $symbol);
        $lines[] = '';
        $lines[] = $this->formatMaintenances($client);
        $lines[] = '';
        $lines[] = $this->formatInsurances($client);

        return implode("\n", $lines);
    }

    private function formatPayments(RentalClient $client, string $symbol): string
    {
        $schedule = $client->schedulePaymentsQuery()->orderBy('due_date')->get();

        $pending = $schedule
            ->whereIn('status', ['pending', 'overdue'])
            ->sortBy('due_date')
            ->take(10);

        $paid = $schedule
            ->where('status', 'paid')
            ->sortByDesc('due_date')
            ->take(3);

        $overdue = $schedule->where('status', 'overdue')->count();

        $lines = ['Платежи по графику:'];
        if ($overdue > 0) {
            $lines[] = "Просроченных платежей: {$overdue}";
        }

        if ($pending->isEmpty()) {
            $lines[] = 'Ближайших платежей нет (все оплачены или график пуст).';
        } else {
            $lines[] = 'Ближайшие платежи:';
            foreach ($pending as $payment) {
                $lines[] = '- '.$payment->due_date?->format('d.m.Y')
                    .': '.$this->money((float) $payment->amount, $symbol)
                    .' ('.$this->paymentStatusLabel($payment->status).')';
            }
        }

        if ($paid->isNotEmpty()) {
            $lines[] = 'Последние оплаченные:';
            foreach ($paid as $payment) {
                $lines[] = '- '.$payment->due_date?->format('d.m.Y')
                    .': '.$this->money((float) $payment->amount, $symbol);
            }
        }

        return implode("\n", $lines);
    }

    private function formatMaintenances(RentalClient $client): string
    {
        $contract = $client->activeContract();
        $query = RentalClientMaintenance::query()
            ->where('rental_client_id', $client->id)
            ->whereIn('status', ['planned', 'scheduled'])
            ->where('scheduled_at', '>=', now()->startOfDay())
            ->orderBy('scheduled_at')
            ->limit(5);

        if ($contract?->rental_client_vehicle_id) {
            $query->where(function ($q) use ($contract) {
                $q->where('rental_client_vehicle_id', $contract->rental_client_vehicle_id)
                    ->orWhereNull('rental_client_vehicle_id');
            });
        }

        $upcoming = $query->get();

        if ($upcoming->isEmpty()) {
            return 'ТО / сервис: запланированных работ не найдено.';
        }

        $lines = ['ТО / сервис:'];
        foreach ($upcoming as $item) {
            $car = $item->vehicle
                ? trim($item->vehicle->make.' '.$item->vehicle->model)
                : 'автомобиль';
            $lines[] = '- '.$item->title.' ('.$car.'): '.$item->scheduled_at?->format('d.m.Y');
        }

        return implode("\n", $lines);
    }

    private function formatInsurances(RentalClient $client): string
    {
        $active = RentalClientInsurance::query()
            ->where('rental_client_id', $client->id)
            ->where('valid_until', '>=', now()->startOfDay())
            ->orderBy('valid_until')
            ->get();

        if ($active->isEmpty()) {
            return 'Страховка: активных полисов не найдено.';
        }

        $lines = ['Страховка:'];
        foreach ($active as $policy) {
            $lines[] = '- '.$policy->provider.' до '.$policy->valid_until?->format('d.m.Y');
        }

        return implode("\n", $lines);
    }

    private function money(float $amount, string $symbol): string
    {
        return number_format($amount, 0, '.', ' ').' '.$symbol;
    }

    private function paymentStatusLabel(string $status): string
    {
        return match ($status) {
            'overdue' => 'просрочен',
            'paid' => 'оплачен',
            default => 'ожидается',
        };
    }
}
