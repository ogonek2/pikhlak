@php
    $goal = (float) $contract->first_payment;
    $paid = (float) $downPayments->where('status', 'paid')->sum('amount');
    $currency = strtoupper($contract->currency ?: 'USD');
@endphp

<div class="mb-4 flex flex-wrap items-center gap-3">
    <span class="bg-emerald-900/50 px-3 py-1.5 text-sm text-emerald-300">
        Перший внесок: {{ $currency }} {{ number_format($goal, 2, '.', ',') }}
    </span>
    <span class="bg-amber-900/40 px-3 py-1.5 text-sm text-amber-200">
        Оплачено: {{ $currency }} {{ number_format($paid, 2, '.', ',') }}
    </span>
    <button type="button" data-open-modal="modal-buyout-down-payment"
            class="ml-auto bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">
        Додати платіж
    </button>
</div>

<div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Список платежів першого внеску</div>
<div class="mt-2 overflow-x-auto border border-slate-800">
    <table class="w-full min-w-[700px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-3 py-2">#</th>
            <th class="px-3 py-2">Дата платежу</th>
            <th class="px-3 py-2">Примітка</th>
            <th class="px-3 py-2">Сума платежу</th>
            <th class="px-3 py-2">Дії</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($downPayments as $i => $payment)
            @php $cur = strtoupper($payment->currency ?: $currency); @endphp
            <tr class="bg-slate-950/50">
                <td class="px-3 py-3 text-slate-500">{{ $i + 1 }}</td>
                <td class="px-3 py-3 text-slate-300">
                    {{ ($payment->paid_at ?? $payment->created_at)?->format('d.m.Y, H:i') }}
                    @if (! $payment->isPaid())
                        <div class="mt-0.5 text-xs text-amber-400">{{ config('client_portal.payment_statuses.'.$payment->status) }}</div>
                    @endif
                </td>
                <td class="px-3 py-3 text-slate-400">{{ $payment->notes ?: '—' }}</td>
                <td class="px-3 py-3 font-medium text-emerald-400">+ {{ $cur }} {{ number_format((float) $payment->amount, 2, '.', ',') }}</td>
                <td class="px-3 py-3">
                    <form method="POST" action="{{ route('admin.client.contracts.buyout.down-payments.destroy', [$contract, $payment]) }}"
                          onsubmit="return confirm('Видалити платіж?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-400 hover:text-red-300">✕</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-3 py-8 text-center text-slate-500">Платежів першого внеску ще немає</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
