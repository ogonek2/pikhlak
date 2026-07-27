@extends('admin.layouts.app')
@section('title', 'Викуп '.$contract->contract_number)
@section('content_class', 'p-0')
@section('content')
@php
    $tabs = [
        'schedule' => 'Графік платежів',
        'down_payment' => 'Графік першого внеску',
        'deposit' => 'Графік депозиту',
        'maintenance' => 'Баланс ТО',
    ];
    $statusClass = match ($contract->status) {
        'active' => 'bg-emerald-800 text-emerald-100',
        'completed' => 'bg-sky-900 text-sky-100',
        'cancelled' => 'bg-red-900 text-red-100',
        default => 'bg-slate-800 text-slate-300',
    };
    $phone = $client?->phones->firstWhere('is_primary') ?? $client?->phones->first();
    $photo = $client?->primaryPhotoUrl();
    $carThumb = $contract->car?->primaryPhotoUrl();
    $paidTotal = $contract->downPaymentPaidTotal() + $contract->schedulePaidTotal();
    $balance = (float) $contract->total_amount - $paidTotal;
    $downPaid = $contract->downPaymentPaidTotal();
    $daysLeft = $currentPeriod?->period_end
        ? max(0, now()->startOfDay()->diffInDays($currentPeriod->period_end, false))
        : null;
@endphp

<div class="grid min-h-[calc(100vh-4rem)] lg:grid-cols-[300px_1fr]">
    <aside class="border-r border-slate-800 bg-slate-900/90 p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <div class="text-lg font-semibold text-violet-400">{{ $contract->contract_number ?: '#'.$contract->id }}</div>
                <div class="mt-0.5 text-xs text-slate-500">
                    {{ $contract->rent_start?->format('d.m.Y') }}
                    @if ($contract->rent_end)
                        — {{ $contract->rent_end->format('d.m.Y') }}
                    @endif
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium {{ $statusClass }}">
                <span class="h-1.5 w-1.5 bg-current"></span>
                {{ $contract->statusLabel() }}
            </span>
        </div>

        <div class="mt-3 text-lg font-semibold text-amber-300">{{ $contract->money($balance) }}</div>

        <div class="mt-4 grid grid-cols-3 gap-2 text-center text-[11px]">
            <div class="border border-slate-800 bg-slate-950/60 px-1 py-2">
                <div class="text-slate-500">Сума викупу</div>
                <div class="mt-1 font-medium text-slate-200">{{ $contract->money($contract->buyout_sum ?: $contract->total_amount) }}</div>
            </div>
            <div class="border border-slate-800 bg-slate-950/60 px-1 py-2">
                <div class="text-slate-500">Перший внесок</div>
                <div class="mt-1 font-medium text-slate-200">{{ $contract->money($contract->first_payment) }}</div>
            </div>
            <div class="border border-slate-800 bg-slate-950/60 px-1 py-2">
                <div class="text-slate-500">До погашення</div>
                <div class="mt-1 font-medium text-slate-200">{{ $contract->money($contract->amountToPayoff()) }}</div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-end justify-between gap-2">
            <div>
                <div class="text-2xl font-semibold text-white">{{ $contract->money($contract->monthly_amount) }}</div>
                <div class="text-xs text-amber-400/90">Оплата за період</div>
            </div>
        </div>

        <dl class="mt-4 space-y-2 border-t border-slate-800 pt-3 text-xs">
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Платіжний період</dt><dd class="text-slate-200">{{ $contract->paymentPeriodLabel() }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">День платежу</dt><dd class="text-slate-200">{{ $contract->payment_day ? str_pad((string) $contract->payment_day, 2, '0', STR_PAD_LEFT) : '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Строк кредитування</dt><dd class="text-slate-200">{{ $contract->termYearsLabel() }}</dd></div>
        </dl>

        <div class="mt-5 border-t border-slate-800 pt-4">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Клієнт</div>
            <div class="mt-3 flex gap-3">
                <div class="h-12 w-12 shrink-0 overflow-hidden border border-slate-800 bg-slate-950">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="" class="h-full w-full object-cover">
                    @endif
                </div>
                <div>
                    @if ($client)
                        <a href="{{ route('admin.client.clients.show', $client) }}" class="font-medium text-white hover:text-sky-400">{{ $client->displayName() }}</a>
                        @if ($phone)<div class="mt-1 text-xs text-slate-400">{{ $phone->phone }}</div>@endif
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-5 border-t border-slate-800 pt-4">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Автомобіль</div>
            <div class="mt-3 flex gap-3">
                <div class="h-12 w-16 shrink-0 overflow-hidden border border-slate-800 bg-slate-950">
                    @if ($carThumb)
                        <img src="{{ $carThumb }}" alt="" class="h-full w-full object-cover">
                    @endif
                </div>
                <div>
                    <div class="font-medium text-white">{{ $contract->displayCarTitle() }}</div>
                    <div class="mt-1">
                        @include('admin.cars.partials.plate', [
                            'plate' => $contract->displayPlateRaw(),
                            'formatted' => $contract->displayPlateFormatted(),
                        ])
                    </div>
                </div>
            </div>
        </div>

        <dl class="mt-5 space-y-2 border-t border-slate-800 pt-3 text-xs">
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Ставка</dt><dd class="text-slate-200">{{ $contract->ratePercent() }}%</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Разова комісія</dt><dd class="text-slate-200">{{ round(((float) $contract->one_time_commission) * 100, 1) }}%</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Тип нарахування</dt><dd class="max-w-[140px] text-right text-slate-200">{{ $contract->interestTypeLabel() }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Кількість платежів</dt><dd class="text-slate-200">{{ $schedule->count() }}</dd></div>
        </dl>

        @if ($contract->status === 'active')
            <div class="mt-5 space-y-2">
                <a href="{{ route('admin.client.contracts.buyout.edit', $contract) }}"
                   class="block w-full bg-violet-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-violet-600">
                    Редагувати умови викупу
                </a>
                <button type="button" data-open-modal="modal-buyout-prolong"
                        class="w-full bg-emerald-700 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-600">
                    Пролонгація викупу
                </button>
            </div>

            <form method="POST" action="{{ route('admin.client.contracts.buyout.terminate', $contract) }}"
                  class="mt-4 border border-violet-900/50 bg-violet-950/30 p-3"
                  data-confirm-form
                  onsubmit="return confirm('Завершити договір викупу?')">
                @csrf
                <input type="hidden" name="reason" value="completed">
                <label class="flex cursor-pointer items-start gap-2 text-sm text-violet-100">
                    <input type="checkbox" data-confirm-check class="mt-0.5 border-violet-700 bg-violet-950">
                    <span>Завершити викуп? Підтвердіть дію</span>
                </label>
                <button type="submit" data-confirm-btn disabled class="mt-2 w-full bg-violet-800 px-3 py-2 text-sm text-white opacity-40 hover:bg-violet-700 disabled:cursor-not-allowed">Підтвердити</button>
            </form>

            <form method="POST" action="{{ route('admin.client.contracts.buyout.terminate', $contract) }}"
                  class="mt-3 border border-red-900/60 bg-red-950/40 p-3"
                  data-confirm-form
                  onsubmit="return confirm('Скасувати договір викупу? Авто повернеться на базу.')">
                @csrf
                <input type="hidden" name="reason" value="cancelled">
                <label class="flex cursor-pointer items-start gap-2 text-sm text-red-200">
                    <input type="checkbox" data-confirm-check class="mt-0.5 border-red-700 bg-red-950">
                    <span>Видалити / скасувати договір?</span>
                </label>
                <button type="submit" data-confirm-btn disabled class="mt-2 w-full bg-red-800 px-3 py-2 text-sm text-white opacity-40 hover:bg-red-700 disabled:cursor-not-allowed">Підтвердити</button>
            </form>
        @endif

        <a href="{{ route('admin.client.contracts.buyout.index') }}" class="mt-4 inline-block text-xs text-slate-500 hover:text-white">← Усі договори викупу</a>
    </aside>

    <section class="bg-slate-950">
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-800 bg-slate-900 px-3 py-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.client.contracts.buyout.show', [$contract, 'tab' => $key]) }}"
                   class="relative px-4 py-2 text-sm font-medium {{ $tab === $key ? 'bg-violet-700 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    {{ $label }}
                    @if ($key === 'down_payment' && $downPaid < (float) $contract->first_payment && (float) $contract->first_payment > 0)
                        <span class="absolute right-1 top-1 h-1.5 w-1.5 bg-red-500"></span>
                    @endif
                    @if ($key === 'deposit' && $contract->depositPaidTotal() > 0)
                        <span class="absolute right-1 top-1 h-1.5 w-1.5 bg-emerald-400"></span>
                    @endif
                    @if ($key === 'maintenance' && ($contract->create_maintenance_deposit || $contract->toBalanceRemaining() != 0 || $maintenances->isNotEmpty()))
                        <span class="absolute right-1 top-1 h-1.5 w-1.5 bg-emerald-400"></span>
                    @endif
                </a>
            @endforeach
            <div class="ml-auto">
                <span class="border border-slate-700 px-3 py-1.5 text-xs text-slate-500">Файли</span>
            </div>
        </div>

        <div class="p-4">
            @if ($tab === 'schedule')
                @include('admin.client.contracts.partials.buyout-tab-schedule')
            @elseif ($tab === 'down_payment')
                @include('admin.client.contracts.partials.buyout-tab-down-payment')
            @elseif ($tab === 'deposit')
                <div class="border border-slate-800 bg-slate-900/50 px-4 py-10 text-center text-sm text-slate-500">
                    Графік депозиту · ліміт {{ $contract->money($contract->deposit_amount) }},
                    оплачено {{ $contract->money($contract->depositPaidTotal()) }}
                </div>
            @else
                @include('admin.client.contracts.partials.buyout-tab-maintenance')
            @endif
        </div>
    </section>
</div>

@include('admin.client.contracts.partials.buyout-modal-payment')
@include('admin.client.contracts.partials.buyout-modal-down-payment')
@include('admin.client.contracts.partials.buyout-modals-maintenance')

<div id="modal-buyout-prolong" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4">
    <div class="w-full max-w-md border border-slate-700 bg-slate-900 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="text-base font-semibold text-white">Пролонгація викупу</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form method="POST" action="{{ route('admin.client.contracts.buyout.prolong', $contract) }}" class="space-y-4 p-4">
            @csrf
            <p class="text-sm text-slate-400">
                Додасть нові періоди в кінець графіка зі поточним платежем
                <span class="text-white">{{ $contract->money($contract->monthly_amount) }}</span>.
            </p>
            <div>
                <label class="mb-1 block text-xs text-slate-400">На скільки років продовжити *</label>
                <select name="extra_years" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ([1, 2, 3, 4, 5] as $y)
                        <option value="{{ $y }}" @selected($y === 1)>{{ $y }} {{ $y === 1 ? 'рік' : ($y < 5 ? 'роки' : 'років') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center justify-between gap-3">
                <button type="button" data-close-modal class="border border-slate-600 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Закрити</button>
                <button type="submit" class="bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-600">Пролонгувати</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const modal = document.getElementById(btn.getAttribute('data-open-modal'));
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.style.display = 'flex';
        const amount = btn.getAttribute('data-amount');
        const paymentId = btn.getAttribute('data-payment-id');
        const maintenanceId = btn.getAttribute('data-maintenance-id');
        const title = btn.getAttribute('data-title');
        const cost = btn.getAttribute('data-cost');
        if (amount) {
            const amountInput = modal.querySelector('[name="amount"]');
            if (amountInput) amountInput.value = amount;
        }
        if (paymentId) {
            const pid = modal.querySelector('[name="payment_id"]');
            if (pid) pid.value = paymentId;
        }
        if (maintenanceId) {
            const form = document.getElementById('complete-maintenance-form');
            if (form) {
                form.action = @json(rtrim(url('/admin/client/contracts/buyout/'.$contract->id.'/maintenances'), '/')) + '/' + maintenanceId + '/complete';
            }
            const titleEl = document.getElementById('complete-maintenance-title');
            if (titleEl) titleEl.textContent = title || '—';
            const costEl = document.getElementById('complete-maintenance-cost');
            if (costEl && cost !== null) costEl.value = cost;
        }
    });
});
function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    modal.style.display = 'none';
}
document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => closeModal(btn.closest('[data-modal]')));
});
document.querySelectorAll('[data-modal]').forEach((modal) => {
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(modal); });
});

document.querySelectorAll('[data-confirm-form]').forEach((form) => {
    const check = form.querySelector('[data-confirm-check]');
    const btn = form.querySelector('[data-confirm-btn]');
    if (!check || !btn) return;
    const sync = () => {
        btn.disabled = !check.checked;
        btn.classList.toggle('opacity-40', !check.checked);
    };
    check.addEventListener('change', sync);
    sync();
});
</script>
@endpush
