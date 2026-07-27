@php
    $limit = $contract->depositLimit();
    $paid = $contract->depositPaidTotal();
    $used = $contract->depositUsedTotal();
    $balance = $paid - $used;
    $currency = strtoupper($contract->currency ?: 'UAH');
    $deposits = $contract->depositPayments->sortByDesc(fn ($p) => $p->paid_at?->timestamp ?? $p->created_at?->timestamp ?? 0);
@endphp

<div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Ліміт депозиту</div>
        <div class="mt-1 text-lg font-semibold text-emerald-400">{{ $currency }} {{ number_format($limit, 2, '.', ',') }}</div>
    </div>
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Баланс</div>
        <div class="mt-1 text-lg font-semibold text-emerald-400">{{ $currency }} {{ number_format($balance, 2, '.', ',') }}</div>
    </div>
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Оплачено</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $currency }} {{ number_format($paid, 2, '.', ',') }}</div>
    </div>
    <div class="border border-slate-800 bg-slate-900/60 px-4 py-3">
        <div class="text-[10px] uppercase tracking-wide text-slate-500">Використано</div>
        <div class="mt-1 text-lg font-semibold text-white">{{ $currency }} {{ number_format($used, 2, '.', ',') }}</div>
    </div>
</div>

<div class="mb-4">
    <button type="button" data-open-modal="modal-deposit-payment"
            class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">
        Додати платіж
    </button>
</div>

<div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Список платежів по депозиту</div>
<div class="mt-2 overflow-x-auto border border-slate-800">
    <table class="w-full min-w-[700px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-3 py-2">#</th>
            <th class="px-3 py-2">Дата платежу</th>
            <th class="px-3 py-2">Примітка</th>
            <th class="px-3 py-2">Сума</th>
            <th class="px-3 py-2">Дії</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($deposits as $i => $payment)
            @php $cur = strtoupper($payment->currency ?: $currency); @endphp
            <tr class="bg-slate-950/50">
                <td class="px-3 py-3 text-slate-500">{{ $i + 1 }}</td>
                <td class="px-3 py-3 text-slate-300">
                    {{ ($payment->paid_at ?? $payment->created_at)?->format('d.m.Y, H:i') }}
                </td>
                <td class="px-3 py-3 text-slate-400">{{ $payment->notes ?: '—' }}</td>
                <td class="px-3 py-3 font-medium text-emerald-400">+ {{ $cur }} {{ number_format((float) $payment->amount, 2, '.', ',') }}</td>
                <td class="px-3 py-3">
                    <form method="POST" action="{{ route('admin.client.contracts.deposits.destroy', [$contract, $payment]) }}"
                          onsubmit="return confirm('Видалити платіж застави?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-400 hover:text-red-300" title="Видалити">✕</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-3 py-8 text-center text-slate-500">Платежів по депозиту ще немає</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
