@extends('admin.layouts.app')
@section('title', 'Договір оренди')
@section('content_class', 'p-0')
@section('content')
@php
    $presetsJson = collect($presets)->map(fn ($p, $key) => array_merge($p, ['key' => $key]))->values();
@endphp

<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <a href="{{ route('admin.client.contracts.index') }}" class="text-xs text-slate-500 hover:text-white">← Усі договори оренди</a>
    <h1 class="text-lg font-bold">Оренда — додавання договору</h1>
    <p class="mt-1 text-xs text-slate-500">
        При створенні договору обираємо (привʼязуємо) клієнта та авто з каталогу.
        Після привʼязки авто стає недоступним для нових лідів.
    </p>
</div>

<form method="POST" action="{{ route('admin.client.contracts.rent.store') }}" id="rent-contract-form" class="space-y-4 p-4">
    @csrf

    <section class="border border-slate-800 bg-slate-900">
        <div class="flex items-center gap-2 border-b border-slate-800 px-4 py-3">
            <span class="flex h-6 w-6 items-center justify-center bg-violet-600 text-xs font-bold text-white">1</span>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-300">Основні деталі</h2>
        </div>
        <div class="grid gap-4 p-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Клієнт *</label>
                <select name="rental_client_id" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                    <option value="">Оберіть клієнта</option>
                    @foreach ($clients as $c)
                        @php $phone = $c->phones->firstWhere('is_primary') ?? $c->phones->first(); @endphp
                        <option value="{{ $c->id }}" @selected(old('rental_client_id', $selectedClientId) == $c->id)>
                            {{ $c->displayName() }}@if($phone) · {{ $phone->phone }}@endif
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('admin.client.clients.create') }}" class="mt-1 inline-block text-xs text-violet-400 hover:underline">+ Новий клієнт</a>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Автомобіль *</label>
                <select name="car_id" id="car_id" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white">
                    <option value="">Оберіть автомобіль</option>
                    @foreach ($cars as $car)
                        <option value="{{ $car->id }}"
                                data-plate="{{ $car->plateCompact() }}"
                                data-currency="{{ $car->currency ?? 'USD' }}"
                                @selected(old('car_id', $selectedCarId) == $car->id)>
                            {{ $car->title() }}@if($car->plateFormatted()) · {{ $car->plateFormatted() }}@endif
                            — {{ number_format((float) $car->price, 0, '.', ' ') }} {{ $car->currency }}
                        </option>
                    @endforeach
                </select>
                @if ($cars->isEmpty())
                    <p class="mt-1 text-xs text-amber-400">Немає вільних авто на базі. <a href="{{ route('admin.cars.index') }}" class="underline">Каталог</a></p>
                @endif
            </div>
        </div>
    </section>

    <section class="border border-slate-800 bg-slate-900">
        <div class="flex items-center gap-2 border-b border-slate-800 px-4 py-3">
            <span class="flex h-6 w-6 items-center justify-center bg-violet-600 text-xs font-bold text-white">2</span>
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-300">Умови оренди</h2>
        </div>
        <div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Пресет налаштувань</label>
                <select name="preset_key" id="preset_key" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="">Оберіть пресет</option>
                    @foreach ($presets as $key => $preset)
                        <option value="{{ $key }}" @selected(old('preset_key') === $key)>{{ $preset['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Тип *</label>
                <select name="rent_type" id="rent_type" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($rentTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('rent_type', 'fixed') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Номер договору *</label>
                <input name="contract_number" value="{{ old('contract_number') }}" required placeholder="0000-01/01/2026"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs text-slate-500">Період *</label>
                <select name="period_unit" id="period_unit" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($periodUnits as $key => $label)
                        <option value="{{ $key }}" @selected(old('period_unit', 'period_4w') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Дата початку періоду *</label>
                <input name="rent_start" type="date" required value="{{ old('rent_start', now()->format('Y-m-d')) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Дата закінчення періоду *</label>
                <input name="rent_end" type="date" required value="{{ old('rent_end', now()->addMonth()->format('Y-m-d')) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs text-slate-500">Вартість оренди за період *</label>
                <input name="period_cost" id="period_cost" type="number" step="0.01" min="0.01" required
                       value="{{ old('period_cost', 0) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Валюта *</label>
                <select name="currency" id="currency" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($currencies as $key => $label)
                        <option value="{{ $key }}" @selected(old('currency', 'USD') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Держ. номер (опційно)</label>
                <input name="plate_number" id="plate_number" value="{{ old('plate_number') }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
            </div>

            <div>
                <label class="mb-1 block text-xs text-slate-500">Ліміт пробігу *</label>
                <div class="relative">
                    <input name="mileage_limit" id="mileage_limit" type="number" min="0" required
                           value="{{ old('mileage_limit', 0) }}"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 pr-10 text-sm text-white">
                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-500">км</span>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Вартість перепробігу *</label>
                <input name="excess_mileage_rate" id="excess_mileage_rate" type="number" step="0.01" min="0" required
                       value="{{ old('excess_mileage_rate', 0) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Застава *</label>
                <input name="deposit_amount" id="deposit_amount" type="number" step="0.01" min="0" required
                       value="{{ old('deposit_amount', 0) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs text-slate-500">Примітка</label>
                <textarea name="notes" rows="3" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">{{ old('notes') }}</textarea>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Автопродовження періоду *</label>
                <select name="auto_renew" id="auto_renew" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="1" @selected(old('auto_renew', '1') == '1')>Так</option>
                    <option value="0" @selected(old('auto_renew') === '0' || old('auto_renew') === 0)>Ні</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Строк продовження *</label>
                <input name="renew_term" id="renew_term" type="number" min="1" max="120" required
                       value="{{ old('renew_term', 1) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.client.contracts.index') }}" class="border border-slate-700 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">← Назад</a>
        <button type="submit" class="bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-emerald-500">
            Додати оренду
        </button>
    </div>
</form>

@push('scripts')
<script>
(function () {
    const presets = @json($presetsJson);
    const presetSelect = document.getElementById('preset_key');
    const carSelect = document.getElementById('car_id');

    function applyPreset(key) {
        const p = presets.find((x) => x.key === key);
        if (!p) return;
        const set = (id, val) => { const el = document.getElementById(id); if (el && val != null) el.value = val; };
        set('rent_type', p.rent_type);
        set('period_unit', p.period_unit);
        set('period_cost', p.period_cost);
        set('currency', p.currency);
        set('mileage_limit', p.mileage_limit);
        set('excess_mileage_rate', p.excess_mileage_rate);
        set('deposit_amount', p.deposit_amount);
        set('auto_renew', p.auto_renew ? '1' : '0');
        set('renew_term', p.renew_term);
    }

    presetSelect?.addEventListener('change', () => applyPreset(presetSelect.value));

    carSelect?.addEventListener('change', () => {
        const opt = carSelect.selectedOptions[0];
        if (!opt) return;
        const plate = opt.dataset.plate;
        const currency = opt.dataset.currency;
        if (plate && !document.getElementById('plate_number').value) {
            document.getElementById('plate_number').value = plate;
        }
        if (currency) document.getElementById('currency').value = currency;
    });
})();
</script>
@endpush
@endsection
