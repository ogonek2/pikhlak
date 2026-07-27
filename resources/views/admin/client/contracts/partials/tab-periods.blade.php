@php
    $currency = strtoupper($contract->currency ?: 'UAH');
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Поточний період оренди</h2>
    @if ($currentPeriod && in_array($currentPeriod->status, ['pending', 'overdue'], true))
        <form method="POST" action="{{ route('admin.client.contracts.periods.close', [$contract, $currentPeriod]) }}"
              onsubmit="return confirm('Закрити поточний період?')">
            @csrf
            <button type="submit" class="border border-cyan-700 bg-cyan-950 px-3 py-1.5 text-sm text-cyan-300 hover:bg-cyan-900">
                Закрити період
            </button>
        </form>
    @endif
</div>

<div class="overflow-x-auto border border-slate-800">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-3 py-2">Період</th>
            <th class="px-3 py-2">Очікуємо до оплати</th>
            <th class="px-3 py-2">Сплачено</th>
            <th class="px-3 py-2">Дії</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($visiblePeriods as $period)
            @php
                $isPaid = $period->isPaid();
                $cur = strtoupper($period->currency ?: $currency);
            @endphp
            <tr class="bg-slate-950/50">
                <td class="px-3 py-3">
                    @if ($period->period_start && $period->period_end)
                        <span class="text-slate-200">{{ $period->period_start->format('d.m.Y') }}</span>
                        <span class="text-slate-600"> → </span>
                        <span class="text-slate-200">{{ $period->period_end->format('d.m.Y') }}</span>
                    @else
                        <span class="text-slate-400">{{ $period->notes ?: 'Період #'.$period->period_index }}</span>
                    @endif
                    @if ($isPaid)
                        <div class="mt-1"><span class="bg-emerald-900/50 px-2 py-0.5 text-[11px] text-emerald-300">Оплачено</span></div>
                    @elseif ($period->status === 'overdue')
                        <div class="mt-1"><span class="bg-red-900/50 px-2 py-0.5 text-[11px] text-red-300">Прострочено</span></div>
                    @elseif ($period->status === 'cancelled')
                        <div class="mt-1"><span class="bg-slate-800 px-2 py-0.5 text-[11px] text-slate-400">Закрито</span></div>
                    @endif
                </td>
                <td class="px-3 py-3">
                    @if ($isPaid)
                        <span class="text-slate-500">—</span>
                    @else
                        <div class="text-slate-200">{{ $cur }} {{ number_format((float) $period->amount, 2, '.', ',') }}</div>
                        @if ($period->status !== 'cancelled')
                            <div class="mt-0.5 text-xs text-amber-400/80">Залишок: {{ $cur }} {{ number_format((float) $period->amount, 2, '.', ',') }}</div>
                        @endif
                    @endif
                </td>
                <td class="px-3 py-3 text-slate-300">
                    @if ($isPaid)
                        {{ $cur }} {{ number_format((float) $period->amount, 2, '.', ',') }}
                        @if ($period->paid_at)
                            <div class="mt-1 text-xs text-slate-500">{{ $period->paid_at->format('d.m.Y H:i') }}</div>
                        @endif
                    @else
                        0.00
                    @endif
                </td>
                <td class="px-3 py-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if (! $isPaid && $period->status !== 'cancelled')
                            <button type="button"
                                    data-open-modal="modal-period-payment"
                                    data-payment-id="{{ $period->id }}"
                                    data-amount="{{ (float) $period->amount }}"
                                    class="bg-violet-700 px-3 py-1.5 font-medium text-white hover:bg-violet-600">
                                Додати платіж
                            </button>
                            <form method="POST" action="{{ route('admin.client.contracts.periods.destroy', [$contract, $period]) }}"
                                  onsubmit="return confirm('Видалити період?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:text-red-300">Видалити період</button>
                            </form>
                        @endif
                        @if ($period->notes)
                            <span class="text-slate-600" title="{{ $period->notes }}">i</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="px-3 py-8 text-center text-slate-500">Періодів ще немає</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($rentPeriods->count() > 2)
    <div class="mt-3">
        @if ($showAllPeriods)
            <a href="{{ route('admin.client.contracts.show', [$contract, 'tab' => 'periods']) }}" class="text-sm text-sky-400 hover:text-sky-300">
                Показати менше
            </a>
        @else
            <a href="{{ route('admin.client.contracts.show', [$contract, 'tab' => 'periods', 'all_periods' => 1]) }}" class="text-sm text-sky-400 hover:text-sky-300">
                Показати всі {{ $rentPeriods->count() }} періодів
            </a>
        @endif
    </div>
@endif
