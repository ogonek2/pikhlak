@php
    $nextPayment = null;
    $daysLeft = null;
    if ($contract) {
        $nextPayment = \App\Models\RentalClientPayment::query()
            ->where('rental_client_id', $contract->rental_client_id)
            ->whereIn('status', ['pending', 'overdue'])
            ->orderBy('due_date')
            ->first();
        if ($nextPayment?->due_date) {
            $daysLeft = now()->startOfDay()->diffInDays($nextPayment->due_date, false);
        }
    }
@endphp

<div class="space-y-4">
    <div class="border border-slate-800 bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Список послуг / договір</h3>
            @if ($contract)
                <span class="bg-emerald-800 px-2 py-0.5 text-xs text-emerald-100">{{ $contract->buyout_option ? 'Викуп' : 'Оренда' }} · {{ config('client_portal.contract_statuses.'.$contract->status, $contract->status) }}</span>
            @endif
        </div>
        <div class="p-4">
            @if (! $contract)
                <p class="text-sm text-slate-500">Авто на базі — активного договору немає.</p>
            @else
                @if ($orphanLock ?? false)
                    <div class="mb-3 border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
                        Авто заблоковане «висячим» договором
                        @if ($trashedClient ?? null)
                            (клієнт «{{ $trashedClient->displayName() }}» видалений)
                        @else
                            (клієнт відсутній)
                        @endif.
                        <form method="POST" action="{{ route('admin.cars.release-to-base', $car) }}" class="mt-2 inline">
                            @csrf
                            <button type="submit" class="bg-amber-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-500"
                                    onclick="return confirm('Розірвати договори і повернути авто на базу?')">
                                Повернути на базу
                            </button>
                        </form>
                    </div>
                @endif
                <div class="grid gap-4 lg:grid-cols-3">
                    <div class="border border-slate-800 bg-slate-950 p-4 lg:col-span-1">
                        <div class="text-xs text-slate-500">Залишилось днів до платежу</div>
                        <div class="mt-1 text-3xl font-bold {{ ($daysLeft ?? 0) < 0 ? 'text-red-400' : 'text-white' }}">{{ $daysLeft !== null ? $daysLeft : '—' }}</div>
                        @if ($nextPayment)
                            <div class="mt-4 text-xs text-slate-500">Сума платежу за період</div>
                            <div class="text-2xl font-bold text-emerald-400">${{ number_format((float) $nextPayment->amount, 2, '.', ',') }}</div>
                            <div class="mt-1 text-xs text-slate-500">до {{ $nextPayment->due_date?->format('d.m.Y') }}</div>
                        @endif
                    </div>
                    <div class="border border-slate-800 bg-slate-950 p-4 lg:col-span-2">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-slate-800">
                            <tr>
                                <td class="py-2 text-slate-500">Договір</td>
                                <td class="py-2 text-right text-white">{{ $contract->contract_number }}</td>
                            </tr>
                            <tr>
                                <td class="py-2 text-slate-500">Період</td>
                                <td class="py-2 text-right text-white">{{ $contract->rent_start?->format('d.m.Y') }} — {{ $contract->rent_end?->format('d.m.Y') }}</td>
                            </tr>
                            <tr>
                                <td class="py-2 text-slate-500">Платіж / 4 тиж.</td>
                                <td class="py-2 text-right text-white">{{ number_format((float) $contract->monthly_amount, 2, '.', ' ') }} {{ $contract->currency }}</td>
                            </tr>
                            <tr>
                                <td class="py-2 text-slate-500">Клієнт</td>
                                <td class="py-2 text-right">
                                    @if ($client)
                                        <a href="{{ route('admin.client.clients.show', $client) }}" class="text-sky-400 hover:underline">{{ $client->displayName() }}</a>
                                    @elseif ($trashedClient ?? null)
                                        <span class="text-amber-300">{{ $trashedClient->displayName() }} (видалений)</span>
                                    @else — @endif
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="border border-slate-800 bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Характеристики</h3>
            <a href="{{ route('admin.cars.edit', $car) }}" class="text-xs text-violet-400 hover:underline">Редагувати поля</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-950 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2 text-left">Назва</th>
                    <th class="px-4 py-2 text-left">Значення</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                @foreach ([
                    'Рік' => $car->year,
                    'Тип кузова' => $bodyLabel,
                    'Колір' => $car->spec('color'),
                    'КПП' => $trLabel,
                    'Обʼєм двигуна' => $car->spec('engine_volume') ?: $car->spec('engine'),
                    'Дата купівлі' => $car->spec('purchase_date'),
                    'Вартість купівлі' => $car->spec('purchase_price') ? number_format((float) $car->spec('purchase_price'), 0, '.', ' ').' '.$car->spec('purchase_currency') : null,
                    'Пробіг' => $car->spec('mileage') ? $car->spec('mileage').' '.($car->spec('mileage_unit') ?: 'км') : null,
                    'Ціна в каталозі' => $car->formattedPrice(),
                    'VIN' => $car->vin,
                    'Гос. номер' => $car->plateFormatted(),
                    'Опис' => $car->description,
                ] as $label => $value)
                    <tr>
                        <td class="px-4 py-2 text-slate-500">{{ $label }}</td>
                        <td class="px-4 py-2 text-slate-200">{{ $value ?: '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="border border-slate-800 bg-slate-900">
        <div class="border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Історія статусу флота</h3>
        </div>
        <div class="p-4 text-sm text-slate-400">
            Поточний: <span class="text-white">{{ $car->fleetStatusLabel() }}</span>
            · каталог: <span class="text-white">{{ $car->catalogStatusLabel() }}</span>
            @if ($client)
                · клієнт: <span class="text-white">{{ $client->full_name }}</span>
            @endif
        </div>
    </div>
</div>
