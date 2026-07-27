<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3 border border-slate-800 bg-slate-900 px-4 py-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="tab" value="payments">
            <input type="date" name="from" value="{{ request('from') }}" class="border border-slate-700 bg-slate-950 px-2 py-1.5 text-sm text-white">
            <span class="text-slate-600">—</span>
            <input type="date" name="to" value="{{ request('to') }}" class="border border-slate-700 bg-slate-950 px-2 py-1.5 text-sm text-white">
            <button class="bg-violet-700 px-3 py-1.5 text-sm text-white hover:bg-violet-600">Підтвердити</button>
        </form>
        <div class="text-right text-xs">
            <div class="text-slate-500">Зведення оплачених платежів</div>
            <div class="mt-1 space-x-3 font-semibold text-emerald-400">
                <span>UAH {{ number_format($paymentSummary['UAH'] ?? 0, 2, '.', ',') }}</span>
                <span>$ {{ number_format($paymentSummary['USD'] ?? 0, 2, '.', ',') }}</span>
                <span>€ {{ number_format($paymentSummary['EUR'] ?? 0, 2, '.', ',') }}</span>
            </div>
        </div>
    </div>

    @if (! $contract)
        <div class="border border-slate-800 bg-slate-900 px-4 py-8 text-center text-sm text-slate-500">
            Немає активного договору — платежів немає.
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-2">
            <form method="GET" class="flex gap-2">
                <input type="hidden" name="tab" value="payments">
                <input type="hidden" name="from" value="{{ request('from') }}">
                <input type="hidden" name="to" value="{{ request('to') }}">
                <input name="remark" value="{{ request('remark') }}" placeholder="Пошук по примітці"
                       class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                <button class="border border-slate-600 px-3 py-2 text-sm text-slate-300">Знайти</button>
            </form>
            @if ($client)
                <a href="{{ route('admin.client.clients.show', [$client, 'tab' => 'payments']) }}"
                   class="bg-violet-700 px-4 py-2 text-sm text-white hover:bg-violet-600">Додати платіж у картці клієнта</a>
            @endif
        </div>

        <div class="w-full overflow-x-auto border border-slate-800">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-900 text-[11px] uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Дата</th>
                    <th class="px-3 py-2">Тип</th>
                    <th class="px-3 py-2">Клієнт / авто</th>
                    <th class="px-3 py-2">Примітка</th>
                    <th class="px-3 py-2">Платіж</th>
                    <th class="px-3 py-2">Статус</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 bg-slate-950/40">
                @forelse ($payments as $payment)
                    <tr class="hover:bg-slate-900/60">
                        <td class="px-3 py-2 whitespace-nowrap text-slate-300">{{ $payment->due_date?->format('d.m.Y') }}@if($payment->paid_at)<div class="text-[10px] text-slate-500">оплачено {{ $payment->paid_at->format('d.m.Y') }}</div>@endif</td>
                        <td class="px-3 py-2">
                            <div>{{ $contract->buyout_option ? 'Викуп' : 'Оренда' }}</div>
                            <div class="text-[10px] text-slate-500">#{{ $payment->id }}</div>
                        </td>
                        <td class="px-3 py-2">
                            <div>{{ $client?->full_name }}</div>
                            <div class="mt-1">@include('admin.cars.partials.plate', ['car' => $car])</div>
                        </td>
                        <td class="px-3 py-2 text-slate-500">{{ $payment->notes ?: '—' }}</td>
                        <td class="px-3 py-2 font-medium {{ $payment->status === 'paid' ? 'text-emerald-400' : 'text-amber-300' }}">
                            {{ $payment->status === 'paid' ? '+' : '' }}
                            {{ number_format((float) $payment->amount, 2, '.', ' ') }} {{ $contract->currency }}
                        </td>
                        <td class="px-3 py-2 text-xs text-slate-400">{{ config('client_portal.payment_statuses.'.$payment->status, $payment->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">Платежів немає</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($payments, 'hasPages') && $payments->hasPages())
            <div>{{ $payments->links() }}</div>
        @endif
    @endif
</div>
