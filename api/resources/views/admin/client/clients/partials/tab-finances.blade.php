@php
    $active = $activeContracts ?? collect();
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold">Фінанси клієнта</h3>
            <p class="text-xs text-slate-500">Послуги, де фігурує клієнт</p>
        </div>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div class="border border-slate-800 bg-slate-900 px-3 py-2">
                <div class="text-[10px] uppercase text-slate-500">Всього по платежах</div>
                <div class="text-sm font-semibold text-emerald-400">${{ number_format($paidTotal ?? 0, 2) }}</div>
            </div>
            <div class="border border-slate-800 bg-slate-900 px-3 py-2">
                <div class="text-[10px] uppercase text-slate-500">Поточний борг</div>
                <div class="text-sm font-semibold text-red-400">${{ number_format($debtTotal ?? 0, 2) }}</div>
            </div>
            <div class="border border-slate-800 bg-slate-900 px-3 py-2">
                <div class="text-[10px] uppercase text-slate-500">Депозит</div>
                <div class="text-sm text-slate-400">Немає балансу</div>
            </div>
            <div class="border border-slate-800 bg-slate-900 px-3 py-2">
                <div class="text-[10px] uppercase text-slate-500">Борг по депозитах</div>
                <div class="text-sm text-slate-400">Немає боргу</div>
            </div>
        </div>
    </div>

    <section class="border border-slate-800 bg-slate-900">
        <div class="border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Список активних викупів / оренд</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="text-[11px] uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-3 py-2">Викуп / оренда</th>
                    <th class="px-3 py-2">Завершення</th>
                    <th class="px-3 py-2">Автомобіль</th>
                    <th class="px-3 py-2">Період</th>
                    <th class="px-3 py-2">Платіж</th>
                    <th class="px-3 py-2">Залишилось</th>
                    <th class="px-3 py-2"></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                @forelse ($active as $contract)
                    @php
                        $due = (float) ($debtTotal ?? 0);
                        $paid = (float) ($paidTotal ?? 0);
                    @endphp
                    <tr>
                        <td class="px-3 py-3">
                            <div class="font-medium text-white">{{ $contract->buyout_option ? 'Викуп' : 'Оренда' }} {{ $contract->contract_number ?: $contract->id }}</div>
                            <div class="text-xs text-slate-500">{{ $contract->rent_start?->format('d.m.Y') }}</div>
                        </td>
                        <td class="px-3 py-3">
                            <span class="bg-emerald-800 px-2 py-0.5 text-xs text-emerald-100">
                                {{ config('client_portal.contract_statuses.'.$contract->status, $contract->status) }}
                            </span>
                            <div class="mt-1 text-xs text-slate-500">{{ $contract->rent_end?->format('d.m.Y') ?: '—' }}</div>
                        </td>
                        <td class="px-3 py-3">
                            @if ($contract->displayCarTitle() !== '—')
                                <div>{{ $contract->displayCarTitle() }}</div>
                                <div class="mt-1">
                                    @include('admin.cars.partials.plate', [
                                        'plate' => $contract->displayPlateRaw(),
                                        'formatted' => $contract->displayPlateFormatted(),
                                    ])
                                </div>
                            @else — @endif
                        </td>
                        <td class="px-3 py-3 text-xs text-slate-400">
                            {{ $contract->rent_start?->format('d.m.Y') }} → {{ $contract->rent_end?->format('d.m.Y') }}
                        </td>
                        <td class="px-3 py-3 text-emerald-400">${{ number_format($paid, 2) }}</td>
                        <td class="px-3 py-3 text-red-400">${{ number_format($due, 2) }}</td>
                        <td class="px-3 py-3 text-right">
                            <form method="POST" action="{{ route('admin.client.clients.contracts.terminate', [$client, $contract]) }}"
                                  onsubmit="return confirm('Розірвати договір і відвʼязати авто?')">
                                @csrf
                                <input type="hidden" name="reason" value="cancelled">
                                <button type="submit" class="text-xs text-red-400 hover:underline">Розірвати</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Немає активних договорів</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="border border-slate-800 bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Останні платежі</h3>
            <a href="{{ route('admin.client.clients.show', [$client, 'tab' => 'finances']) }}#payments" class="text-xs text-violet-400 hover:underline">усі</a>
        </div>
        <div class="overflow-x-auto" id="payments">
            <table class="w-full text-left text-sm">
                <thead class="text-[11px] uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-3 py-2">Дата</th>
                    <th class="px-3 py-2">Тип</th>
                    <th class="px-3 py-2">Сума</th>
                    <th class="px-3 py-2">Статус</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                @forelse ($client->payments->sortByDesc('due_date')->take(20) as $payment)
                    <tr>
                        <td class="px-3 py-2 text-xs text-slate-400">{{ $payment->due_date?->format('d.m.Y') ?: '—' }}</td>
                        <td class="px-3 py-2">{{ config('client_portal.payment_types.'.$payment->type, $payment->type) }}</td>
                        <td class="px-3 py-2 font-medium {{ $payment->status === 'paid' ? 'text-emerald-400' : 'text-amber-300' }}">
                            ${{ number_format((float) $payment->amount, 2) }}
                        </td>
                        <td class="px-3 py-2 text-xs">{{ config('client_portal.payment_statuses.'.$payment->status, $payment->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Платежів немає</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
