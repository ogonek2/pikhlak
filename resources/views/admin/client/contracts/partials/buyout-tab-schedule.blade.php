@php
    $currency = strtoupper($contract->currency ?: 'USD');
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-400">Платежі викупу</h2>
        @if ($daysLeft !== null && $currentPeriod && ! $currentPeriod->isPaid())
            <p class="mt-1 text-xs text-slate-500">Залишилось днів для погашення періоду: {{ $daysLeft }}</p>
        @endif
    </div>
    <button type="button"
            data-open-modal="modal-buyout-payment"
            data-payment-id="{{ $currentPeriod?->id }}"
            data-amount="{{ (float) ($currentPeriod?->amount ?? $contract->monthly_amount) }}"
            class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">
        Додати платіж
    </button>
</div>

<div class="overflow-x-auto border border-slate-800">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-3 py-2">Період</th>
            <th class="px-3 py-2">Очікується</th>
            <th class="px-3 py-2">Тіло, процент</th>
            <th class="px-3 py-2">Оплачено</th>
            <th class="px-3 py-2">Залишилось</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($visibleSchedule as $period)
            @php
                $isPaid = $period->isPaid();
                $cur = strtoupper($period->currency ?: $currency);
                $left = $isPaid ? 0 : (float) $period->amount;
            @endphp
            <tr class="bg-slate-950/50">
                <td class="px-3 py-3">
                    @if ($period->period_start && $period->period_end)
                        <span class="text-slate-200">{{ $period->period_start->format('d.m.Y') }}</span>
                        <span class="text-slate-600"> → </span>
                        <span class="text-slate-200">{{ $period->period_end->format('d.m.Y') }}</span>
                    @else
                        <span class="text-slate-400">#{{ $period->period_index }}</span>
                    @endif
                    @if ($isPaid)
                        <div class="mt-1"><span class="bg-emerald-900/50 px-2 py-0.5 text-[11px] text-emerald-300">Оплачено</span></div>
                    @endif
                </td>
                <td class="px-3 py-3 text-slate-200">{{ $cur }} {{ number_format((float) $period->amount, 2, '.', ',') }}</td>
                <td class="px-3 py-3 text-xs text-slate-400">
                    {{ $cur }} {{ number_format((float) ($period->principal_amount ?? 0), 2, '.', ',') }},
                    {{ $cur }} {{ number_format((float) ($period->interest_amount ?? 0), 2, '.', ',') }}
                </td>
                <td class="px-3 py-3 text-slate-300">
                    @if ($isPaid)
                        {{ $cur }} {{ number_format((float) $period->amount, 2, '.', ',') }}
                        @if ($period->paid_at)
                            <div class="mt-1 text-xs text-slate-500">{{ $period->paid_at->format('d.m.Y H:i') }}</div>
                        @endif
                    @else
                        {{ $cur }} 0.00
                    @endif
                </td>
                <td class="px-3 py-3 {{ $left > 0 ? 'text-emerald-400' : 'text-slate-500' }}">
                    {{ $left > 0 ? '+' : '' }}{{ $cur }} {{ number_format($left, 2, '.', ',') }}
                    @if (! $isPaid && $period->status !== 'cancelled')
                        <div class="mt-1">
                            <button type="button"
                                    data-open-modal="modal-buyout-payment"
                                    data-payment-id="{{ $period->id }}"
                                    data-amount="{{ (float) $period->amount }}"
                                    class="text-xs text-violet-400 hover:text-violet-300">Додати платіж</button>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-3 py-8 text-center text-slate-500">Графік ще порожній</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($schedule->count() > 6)
    <div class="mt-3">
        @if ($showAllPeriods)
            <a href="{{ route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'schedule']) }}" class="text-sm text-sky-400 hover:text-sky-300">Показати менше</a>
        @else
            <a href="{{ route('admin.client.contracts.buyout.show', [$contract, 'tab' => 'schedule', 'all_periods' => 1]) }}" class="text-sm text-sky-400 hover:text-sky-300">
                Завантажити періоди (усього {{ $schedule->count() }})
            </a>
        @endif
    </div>
@endif
