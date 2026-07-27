@extends('admin.layouts.app')
@section('title', 'Договір викупу')
@section('content_class', 'p-0')
@section('content')
@php
    $presetsJson = collect($presets)->map(fn ($p, $key) => array_merge($p, ['key' => $key]))->values();
    $carsJson = $cars->map(fn ($c) => [
        'id' => $c->id,
        'price' => (float) $c->price,
        'currency' => $c->currency ?? 'UAH',
        'plate' => $c->plateCompact(),
    ]);
@endphp

<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <a href="{{ route('admin.client.contracts.buyout.index') }}" class="text-xs text-slate-500 hover:text-white">← Усі договори викупу</a>
    <h1 class="text-lg font-bold">Викуп</h1>
    <p class="mt-1 text-xs text-slate-500">Додавання договору викупу</p>
</div>

<form method="POST" action="{{ route('admin.client.contracts.buyout.store') }}" id="buyout-contract-form" class="space-y-4 p-4">
    @csrf

    <section class="border border-slate-800 bg-slate-900">
        <div class="flex items-center gap-2 border-b border-slate-800 px-4 py-3">
            <span class="flex h-6 w-6 items-center justify-center bg-violet-600 text-xs font-bold text-white">1</span>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-300">Основні деталі</h2>
        </div>
        <div class="grid gap-4 p-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Клієнт *</label>
                <div class="flex gap-2">
                    <select name="rental_client_id" required class="min-w-0 flex-1 border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                        <option value="">Оберіть клієнта</option>
                        @foreach ($clients as $c)
                            @php $phone = $c->phones->firstWhere('is_primary') ?? $c->phones->first(); @endphp
                            <option value="{{ $c->id }}" @selected(old('rental_client_id', $selectedClientId) == $c->id)>
                                {{ $c->displayName() }}@if($phone) · {{ $phone->phone }}@endif
                            </option>
                        @endforeach
                    </select>
                    <a href="{{ route('admin.client.clients.create') }}" class="flex h-[42px] w-[42px] shrink-0 items-center justify-center bg-violet-700 text-lg text-white hover:bg-violet-600" title="Новий клієнт">+</a>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Автомобіль *</label>
                <select name="car_id" id="car_id" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                    <option value="">Оберіть автомобіль</option>
                    @foreach ($cars as $car)
                        <option value="{{ $car->id }}"
                                data-price="{{ $car->price }}"
                                data-currency="{{ $car->currency ?? 'UAH' }}"
                                data-plate="{{ $car->plateCompact() }}"
                                @selected(old('car_id', $selectedCarId) == $car->id)>
                            {{ $car->title() }}@if($car->plateFormatted()) · {{ $car->plateFormatted() }}@endif
                            — {{ number_format((float) $car->price, 0, '.', ' ') }} {{ $car->currency }}
                        </option>
                    @endforeach
                </select>
                @if ($cars->isEmpty())
                    <p class="mt-1 text-xs text-amber-400">Немає вільних авто на базі.</p>
                @endif
            </div>
        </div>
    </section>

    <section class="border border-slate-800 bg-slate-900">
        <div class="flex items-center gap-2 border-b border-slate-800 px-4 py-3">
            <span class="flex h-6 w-6 items-center justify-center bg-violet-600 text-xs font-bold text-white">2</span>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-300">Умови викупу</h2>
        </div>
        <div class="space-y-5 p-4">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="mb-1 block text-xs text-slate-500">Передналаштування</label>
                    <select name="preset_key" id="preset_key" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        <option value="">Оберіть передналаштування</option>
                        @foreach ($presets as $key => $preset)
                            <option value="{{ $key }}" @selected(old('preset_key') === $key)>{{ $preset['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-500">Номер договору</label>
                    <input name="contract_number" value="{{ old('contract_number') }}" placeholder="8000000"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-500">Дата оформлення викупу *</label>
                    <input name="rent_start" type="date" required value="{{ old('rent_start', now()->format('Y-m-d')) }}"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-500">Дата першого платежу *</label>
                    <input name="first_payment_date" type="date" required value="{{ old('first_payment_date', now()->format('Y-m-d')) }}"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
            </div>

            <div class="border border-slate-800 bg-slate-950/50 p-4">
                <div class="mb-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Фінанси</div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Сума викупу *</label>
                        <div class="relative">
                            <input name="buyout_sum" id="buyout_sum" type="number" step="0.01" min="0" required
                                   value="{{ old('buyout_sum', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 px-3 py-2 pr-14 text-sm text-white">
                            <span class="currency-suffix pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">UAH</span>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Перший внесок *</label>
                        <div class="relative">
                            <input name="first_payment" id="first_payment" type="number" step="0.01" min="0" required
                                   value="{{ old('first_payment', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 px-3 py-2 pr-14 text-sm text-white">
                            <span class="currency-suffix pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">UAH</span>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Валюта *</label>
                        <select name="currency" id="currency" required class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency', 'UAH') === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Вартість автомобіля</label>
                        <div class="relative">
                            <input name="car_cost" id="car_cost" type="number" step="0.01" min="0" readonly
                                   value="{{ old('car_cost', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900/80 px-3 py-2 pr-14 text-sm text-slate-300">
                            <span class="currency-suffix pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">UAH</span>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Націнка</label>
                        <div class="relative">
                            <input name="markup" id="markup" type="number" step="0.01" min="0" value="{{ old('markup', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 px-3 py-2 pr-14 text-sm text-white">
                            <span class="currency-suffix pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">UAH</span>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Додаткові витрати</label>
                        <div class="relative">
                            <input name="extra_expenses" id="extra_expenses" type="number" step="0.01" min="0" value="{{ old('extra_expenses', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 px-3 py-2 pr-14 text-sm text-white">
                            <span class="currency-suffix pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">UAH</span>
                        </div>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="mb-1 block text-xs text-slate-500">Примітка про доп. витрати</label>
                        <input name="extra_expenses_note" value="{{ old('extra_expenses_note') }}" placeholder="Примітка"
                               class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                    </div>
                </div>
            </div>

            <div class="border border-slate-800 bg-slate-950/50 p-4">
                <div class="mb-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Кредитні умови</div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Платіжний період *</label>
                        <select name="payment_period" id="payment_period" required class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                            @foreach ($paymentPeriods as $key => $label)
                                <option value="{{ $key }}" @selected(old('payment_period', 'monthly') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Строк кредитування *</label>
                        <select name="term_years" id="term_years" required class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                            @foreach ($termYears as $years => $label)
                                <option value="{{ $years }}" @selected(old('term_years', 3) == $years)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Тип нарахування відсотків *</label>
                        <select name="interest_type" id="interest_type" required class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                            @foreach ($interestTypes as $key => $label)
                                <option value="{{ $key }}" @selected(old('interest_type', 'full_buyout') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Ставка *</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">%</span>
                            <input name="overpayment_rate" id="overpayment_rate" type="number" step="0.01" min="0" max="100" required
                                   value="{{ old('overpayment_rate', 40) }}"
                                   class="w-full border border-slate-700 bg-slate-900 py-2 pl-8 pr-3 text-sm text-white">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Разова комісія</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">%</span>
                            <input name="one_time_commission" id="one_time_commission" type="number" step="0.01" min="0" max="100"
                                   value="{{ old('one_time_commission', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 py-2 pl-8 pr-3 text-sm text-white">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Пеня</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">%</span>
                            <input name="penalty_rate" id="penalty_rate" type="number" step="0.01" min="0" max="100"
                                   value="{{ old('penalty_rate', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 py-2 pl-8 pr-3 text-sm text-white">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Нарахування пені через</label>
                        <div class="relative">
                            <input name="penalty_after_days" id="penalty_after_days" type="number" min="0" max="365"
                                   value="{{ old('penalty_after_days', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 px-3 py-2 pr-14 text-sm text-white">
                            <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">днів</span>
                        </div>
                    </div>
                </div>

                <div class="mt-5 border-t border-slate-800 pt-4">
                    <div class="mb-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Налаштування депозиту</div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Сума депозиту</label>
                            <input name="deposit_amount" id="deposit_amount" type="number" step="0.01" min="0"
                                   value="{{ old('deposit_amount', 0) }}"
                                   class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Валюта</label>
                            <select name="deposit_currency" id="deposit_currency" class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                @foreach ($currencies as $code => $label)
                                    <option value="{{ $code }}" @selected(old('deposit_currency', 'UAH') === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Створити депозит Баланс ТО</label>
                            <select name="create_maintenance_deposit" id="create_maintenance_deposit" class="w-full border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                @foreach ($yesNo as $val => $label)
                                    <option value="{{ $val }}" @selected((string) old('create_maintenance_deposit', '1') === (string) $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.client.contracts.buyout.index') }}" class="bg-violet-800 px-4 py-2 text-sm text-white hover:bg-violet-700">← Попередня</a>
        <button type="submit" class="bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">Додати викуп</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const presets = @json($presetsJson);
    const form = document.getElementById('buyout-contract-form');
    const carSelect = document.getElementById('car_id');
    const currencySelect = document.getElementById('currency');

    function syncCurrencyLabels() {
        const cur = currencySelect.value || 'UAH';
        document.querySelectorAll('.currency-suffix').forEach((el) => el.textContent = cur);
    }

    function recalcBuyoutSum() {
        const cost = parseFloat(document.getElementById('car_cost').value || '0');
        const markup = parseFloat(document.getElementById('markup').value || '0');
        const extra = parseFloat(document.getElementById('extra_expenses').value || '0');
        document.getElementById('buyout_sum').value = (cost + markup + extra).toFixed(2);
    }

    function onCarChange() {
        const opt = carSelect.selectedOptions[0];
        if (!opt || !opt.value) return;
        document.getElementById('car_cost').value = parseFloat(opt.dataset.price || '0').toFixed(2);
        if (opt.dataset.currency) {
            currencySelect.value = opt.dataset.currency;
            document.getElementById('deposit_currency').value = opt.dataset.currency;
        }
        syncCurrencyLabels();
        recalcBuyoutSum();
    }

    document.getElementById('preset_key')?.addEventListener('change', (e) => {
        const preset = presets.find((p) => p.key === e.target.value);
        if (!preset) return;
        const set = (id, val) => { const el = document.getElementById(id); if (el && val !== undefined && val !== null) el.value = val; };
        set('payment_period', preset.payment_period);
        set('term_years', preset.term_years);
        set('interest_type', preset.interest_type);
        set('overpayment_rate', preset.overpayment_rate);
        set('one_time_commission', preset.one_time_commission);
        set('penalty_rate', preset.penalty_rate);
        set('penalty_after_days', preset.penalty_after_days);
        set('deposit_amount', preset.deposit_amount);
        set('create_maintenance_deposit', preset.create_maintenance_deposit ? '1' : '0');
        if (preset.currency) {
            set('currency', preset.currency);
            set('deposit_currency', preset.currency);
            syncCurrencyLabels();
        }
    });

    carSelect?.addEventListener('change', onCarChange);
    currencySelect?.addEventListener('change', syncCurrencyLabels);
    ['markup', 'extra_expenses'].forEach((id) => {
        document.getElementById(id)?.addEventListener('input', recalcBuyoutSum);
    });

    syncCurrencyLabels();
    if (carSelect?.value) onCarChange();
})();
</script>
@endpush
