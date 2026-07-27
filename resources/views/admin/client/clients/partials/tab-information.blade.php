@php
    $active = $activeContracts ?? collect();
@endphp

<div class="space-y-4">
    <section class="border border-slate-800 bg-slate-900">
        <div class="border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Список послуг</h3>
            <p class="text-xs text-slate-500">Актуальні договори, повʼязані з цим клієнтом</p>
        </div>
        <div class="space-y-3 p-4">
            @forelse ($active as $contract)
                <div class="border border-slate-800 bg-slate-950 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="bg-emerald-800 px-2 py-0.5 text-xs text-emerald-100">{{ $contract->buyout_option ? 'Викуп' : 'Оренда' }}</span>
                                <span class="font-medium text-white">{{ $contract->contract_number ?: '#'.$contract->id }}</span>
                            </div>
                            <div class="mt-1 text-xs text-slate-500">
                                {{ $contract->rent_start?->format('d.m.Y') ?: '—' }}
                                →
                                {{ $contract->rent_end?->format('d.m.Y') ?: '—' }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-slate-500">Борг</div>
                            <div class="text-lg font-semibold {{ ($debtTotal ?? 0) > 0 ? 'text-red-400' : 'text-emerald-400' }}">
                                ${{ number_format($debtTotal ?? 0, 2) }}
                            </div>
                        </div>
                    </div>

                    @php
                        $next = $client->payments->whereIn('status', ['pending', 'overdue'])->sortBy('due_date')->first();
                        $paidSum = (float) $client->payments->where('status', 'paid')->sum('amount');
                    @endphp

                    @if ($next)
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border border-violet-800/50 bg-violet-950/30 px-3 py-2">
                            <div>
                                <div class="text-xs text-slate-500">Поточний платіж</div>
                                <div class="text-xl font-bold text-white">${{ number_format((float) $next->amount, 2) }}</div>
                                <div class="text-xs text-slate-500">до {{ $next->due_date?->format('d.m.Y') }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.client.clients.payments.paid', [$client, $next]) }}">
                                @csrf
                                <button class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">Оплатити за період</button>
                            </form>
                        </div>
                    @endif

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-400">
                        <span>Платежі: ${{ number_format($contract->monthly_amount ?? 0, 0) }} / {{ $contract->period_weeks ?? 4 }} тиж.</span>
                        <span>Сплачено: <span class="text-emerald-400">${{ number_format($paidSum, 2) }}</span></span>
                        @if ($contract->displayCarTitle() !== '—')
                            <span class="inline-flex flex-wrap items-center gap-2">
                                Авто: {{ $contract->displayCarTitle() }}
                                @include('admin.cars.partials.plate', [
                                    'plate' => $contract->displayPlateRaw(),
                                    'formatted' => $contract->displayPlateFormatted(),
                                ])
                            </span>
                        @endif
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-800 pt-3">
                        <form method="POST" action="{{ route('admin.client.clients.contracts.terminate', [$client, $contract]) }}"
                              onsubmit="return confirm('Розірвати договір і відвʼязати авто? Авто повернеться на базу.')">
                            @csrf
                            <input type="hidden" name="reason" value="cancelled">
                            <button type="submit" class="border border-red-700 px-3 py-1.5 text-sm text-red-400 hover:bg-red-950">
                                Розірвати договір
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.client.clients.contracts.terminate', [$client, $contract]) }}"
                              onsubmit="return confirm('Завершити договір успішно і повернути авто на базу?')">
                            @csrf
                            <input type="hidden" name="reason" value="completed">
                            <button type="submit" class="border border-slate-600 px-3 py-1.5 text-sm text-slate-300 hover:bg-slate-800">
                                Завершити (відвʼязати авто)
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Немає активних послуг.</p>
            @endforelse
        </div>
    </section>

    <section class="border border-slate-800 bg-slate-900">
        <div class="border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Історія використання автомобілів</h3>
            <p class="text-xs text-slate-500">Авто, якими клієнт користується або користувався раніше</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-[11px] uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-2">Дата</th>
                    <th class="px-4 py-2">Статус</th>
                    <th class="px-4 py-2">Автомобіль</th>
                    <th class="px-4 py-2"></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                @forelse ($allContracts as $contract)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $contract->rent_start?->format('d.m.Y H:i') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @php
                                $badge = match ($contract->status) {
                                    'active' => 'bg-emerald-800 text-emerald-100',
                                    'completed' => 'bg-sky-900 text-sky-100',
                                    'cancelled' => 'bg-red-950 text-red-300',
                                    default => 'bg-slate-800 text-slate-300',
                                };
                            @endphp
                            <span class="px-2 py-0.5 text-xs {{ $badge }}">
                                {{ $contract->buyout_option ? 'Викуп' : 'Оренда' }}
                                · {{ config('client_portal.contract_statuses.'.$contract->status, $contract->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($contract->displayCarTitle() !== '—')
                                <div class="font-medium text-white">{{ $contract->displayCarTitle() }}</div>
                                <div class="mt-1">
                                    @include('admin.cars.partials.plate', [
                                        'plate' => $contract->displayPlateRaw(),
                                        'formatted' => $contract->displayPlateFormatted(),
                                    ])
                                </div>
                            @else
                                <span class="text-slate-600">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($contract->status === 'active')
                                <form method="POST" action="{{ route('admin.client.clients.contracts.terminate', [$client, $contract]) }}"
                                      onsubmit="return confirm('Розірвати договір і відвʼязати авто?')" class="inline">
                                    @csrf
                                    <input type="hidden" name="reason" value="cancelled">
                                    <button type="submit" class="text-xs text-red-400 hover:underline">Розірвати</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Історії немає</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
