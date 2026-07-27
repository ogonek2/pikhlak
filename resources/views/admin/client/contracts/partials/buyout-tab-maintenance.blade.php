@php
    $currency = strtoupper($contract->deposit_currency ?: ($contract->currency ?: 'UAH'));
    $limit = (float) ($contract->deposit_amount ?? 0);
    $funded = $contract->toBalanceFundedTotal();
    $used = $contract->toBalanceUsedTotal();
    $balance = $contract->toBalanceRemaining();
    $enabled = (bool) $contract->create_maintenance_deposit;
@endphp

<div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Ліміт / ціль</div>
        <div class="mt-1 text-lg font-semibold text-slate-200">{{ $currency }} {{ number_format($limit, 2, '.', ',') }}</div>
    </div>
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Баланс</div>
        <div class="mt-1 text-lg font-semibold {{ $balance >= 0 ? 'text-emerald-400' : 'text-red-400' }}">
            {{ $currency }} {{ number_format($balance, 2, '.', ',') }}
        </div>
    </div>
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Поповнено</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $currency }} {{ number_format($funded, 2, '.', ',') }}</div>
    </div>
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Витрачено</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $currency }} {{ number_format($used, 2, '.', ',') }}</div>
    </div>
</div>

@if (! $enabled)
    <div class="mb-4 border border-amber-900/40 bg-amber-950/30 px-4 py-3 text-sm text-amber-100">
        Баланс ТО ще не активовано. Перше поповнення увімкне його для цього договору.
    </div>
@endif

<div class="mb-4 flex flex-wrap gap-2">
    <button type="button" data-open-modal="modal-to-balance"
            class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">
        Поповнити баланс
    </button>
    <button type="button" data-open-modal="modal-add-maintenance"
            class="border border-slate-600 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">
        + Запис ТО
    </button>
</div>

<div class="mb-6">
    <div class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Рух коштів Балансу ТО</div>
    <div class="overflow-x-auto border border-slate-800">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-3 py-2">Дата</th>
                <th class="px-3 py-2">Тип</th>
                <th class="px-3 py-2">Примітка</th>
                <th class="px-3 py-2">Сума</th>
                <th class="px-3 py-2">Статус</th>
                <th class="px-3 py-2">Дії</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
            @forelse ($toMovements as $row)
                @php
                    $cur = strtoupper($row->currency ?: $currency);
                    $isCredit = $row->type === 'to_balance';
                @endphp
                <tr class="bg-slate-950/50">
                    <td class="px-3 py-3 text-slate-300">
                        {{ ($row->paid_at ?? $row->due_date ?? $row->created_at)?->format('d.m.Y H:i') }}
                    </td>
                    <td class="px-3 py-3 text-slate-400">
                        {{ $isCredit ? 'Поповнення' : 'Списання' }}
                    </td>
                    <td class="px-3 py-3 text-slate-400">{{ $row->notes ?: '—' }}</td>
                    <td class="px-3 py-3 font-medium {{ $isCredit ? 'text-emerald-400' : 'text-red-400' }}">
                        {{ $isCredit ? '+' : '−' }} {{ $cur }} {{ number_format((float) $row->amount, 2, '.', ',') }}
                    </td>
                    <td class="px-3 py-3 text-xs">
                        @if ($row->status === 'paid')
                            <span class="text-emerald-400">Сплачено</span>
                        @elseif ($row->status === 'pending')
                            <span class="text-amber-400">Очікує</span>
                        @else
                            <span class="text-slate-500">{{ config('client_portal.payment_statuses.'.$row->status) ?? $row->status }}</span>
                        @endif
                    </td>
                    <td class="px-3 py-3">
                        <div class="flex flex-wrap gap-2 text-xs">
                            @if ($isCredit && $row->status === 'pending')
                                <form method="POST" action="{{ route('admin.client.contracts.buyout.to-balance.confirm', [$contract, $row]) }}">
                                    @csrf
                                    <button type="submit" class="text-emerald-400 hover:text-emerald-300">Підтвердити</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.client.contracts.buyout.to-balance.destroy', [$contract, $row]) }}"
                                  onsubmit="return confirm('Видалити запис?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:text-red-300">✕</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-3 py-8 text-center text-slate-500">Рухів по Балансу ТО ще немає</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div>
    <div class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Графік / записи ТО</div>
    <div class="overflow-x-auto border border-slate-800">
        <table class="w-full min-w-[800px] text-left text-sm">
            <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-3 py-2">Назва</th>
                <th class="px-3 py-2">Тип</th>
                <th class="px-3 py-2">Дата</th>
                <th class="px-3 py-2">Вартість</th>
                <th class="px-3 py-2">Статус</th>
                <th class="px-3 py-2">Дії</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
            @forelse ($maintenances as $m)
                <tr class="bg-slate-950/50">
                    <td class="px-3 py-3 text-slate-200">
                        {{ $m->title }}
                        @if ($m->notes)
                            <div class="mt-0.5 text-xs text-slate-500">{{ $m->notes }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-slate-400">{{ $maintenanceTypes[$m->type] ?? $m->type }}</td>
                    <td class="px-3 py-3 text-slate-300">
                        {{ $m->scheduled_at?->format('d.m.Y') ?: '—' }}
                        @if ($m->completed_at)
                            <div class="text-xs text-slate-500">виконано {{ $m->completed_at->format('d.m.Y') }}</div>
                        @endif
                    </td>
                    <td class="px-3 py-3 text-slate-300">
                        {{ $m->cost !== null ? $currency.' '.number_format((float) $m->cost, 2, '.', ',') : '—' }}
                    </td>
                    <td class="px-3 py-3">
                        @php
                            $stClass = match ($m->status) {
                                'completed' => 'text-emerald-400',
                                'cancelled' => 'text-slate-500',
                                'scheduled' => 'text-sky-400',
                                default => 'text-amber-400',
                            };
                        @endphp
                        <span class="{{ $stClass }}">{{ $maintenanceStatuses[$m->status] ?? $m->status }}</span>
                    </td>
                    <td class="px-3 py-3">
                        <div class="flex flex-wrap gap-2 text-xs">
                            @if (! in_array($m->status, ['completed', 'cancelled'], true))
                                <button type="button"
                                        data-open-modal="modal-complete-maintenance"
                                        data-maintenance-id="{{ $m->id }}"
                                        data-title="{{ $m->title }}"
                                        data-cost="{{ (float) ($m->cost ?? 0) }}"
                                        class="text-emerald-400 hover:text-emerald-300">
                                    Виконати
                                </button>
                            @endif
                            <form method="POST" action="{{ route('admin.client.contracts.buyout.maintenances.destroy', [$contract, $m]) }}"
                                  onsubmit="return confirm('Видалити запис ТО?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:text-red-300">✕</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-3 py-8 text-center text-slate-500">Записів ТО ще немає</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
