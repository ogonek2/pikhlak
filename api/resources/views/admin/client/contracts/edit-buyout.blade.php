@extends('admin.layouts.app')
@section('title', 'Умови викупу '.$contract->contract_number)
@section('content_class', 'p-0')
@section('content')
<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <a href="{{ route('admin.client.contracts.buyout.show', $contract) }}" class="text-xs text-slate-500 hover:text-white">← Картка викупу</a>
    <h1 class="text-lg font-bold">Редагувати умови викупу</h1>
    <p class="mt-1 text-xs text-slate-500">
        {{ $contract->displayCarTitle() }}
        @if ($client) · {{ $client->displayName() }} @endif
    </p>
</div>

<form method="POST" action="{{ route('admin.client.contracts.buyout.update', $contract) }}" class="max-w-3xl space-y-4 p-4">
    @csrf
    @method('PUT')

    <section class="border border-slate-800 bg-slate-900 p-4">
        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Основне</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Номер договору</label>
                <input name="contract_number" value="{{ old('contract_number', $contract->contract_number) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">День платежу</label>
                <input name="payment_day" type="number" min="1" max="28" value="{{ old('payment_day', $contract->payment_day) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Дата першого платежу</label>
                <input name="first_payment_date" type="date" value="{{ old('first_payment_date', $contract->first_payment_date?->format('Y-m-d')) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Тип нарахування</label>
                <select name="interest_type" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($interestTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('interest_type', $contract->interest_type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </section>

    <section class="border border-slate-800 bg-slate-900 p-4">
        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Фінанси</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Сума викупу</label>
                <input name="buyout_sum" type="number" step="0.01" min="0" value="{{ old('buyout_sum', $contract->buyout_sum) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Перший внесок (ціль)</label>
                <input name="first_payment" type="number" step="0.01" min="0" value="{{ old('first_payment', $contract->first_payment) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Платіж за період *</label>
                <input name="period_payment" type="number" step="0.01" min="0.01" required value="{{ old('period_payment', $contract->monthly_amount) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                <p class="mt-1 text-[11px] text-slate-500">Оновить суму в усіх неоплачених періодах графіка</p>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Націнка</label>
                <input name="markup" type="number" step="0.01" min="0" value="{{ old('markup', $contract->markup) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Доп. витрати</label>
                <input name="extra_expenses" type="number" step="0.01" min="0" value="{{ old('extra_expenses', $contract->extra_expenses) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Примітка до витрат</label>
                <input name="extra_expenses_note" value="{{ old('extra_expenses_note', $contract->extra_expenses_note) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
        </div>
    </section>

    <section class="border border-slate-800 bg-slate-900 p-4">
        <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Ставки</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-slate-500">Ставка % *</label>
                <input name="overpayment_rate" type="number" step="0.01" min="0" max="100" required
                       value="{{ old('overpayment_rate', $contract->ratePercent()) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Разова комісія %</label>
                <input name="one_time_commission" type="number" step="0.01" min="0" max="100"
                       value="{{ old('one_time_commission', round(((float) $contract->one_time_commission) * 100, 2)) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Пеня %</label>
                <input name="penalty_rate" type="number" step="0.01" min="0" max="100"
                       value="{{ old('penalty_rate', round(((float) $contract->penalty_rate) * 100, 2)) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Пеня через (днів)</label>
                <input name="penalty_after_days" type="number" min="0" max="365"
                       value="{{ old('penalty_after_days', $contract->penalty_after_days) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Депозит</label>
                <input name="deposit_amount" type="number" step="0.01" min="0" value="{{ old('deposit_amount', $contract->deposit_amount) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-500">Валюта депозиту</label>
                <select name="deposit_currency" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($currencies as $code => $label)
                        <option value="{{ $code }}" @selected(old('deposit_currency', $contract->deposit_currency ?: $contract->currency) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-xs text-slate-500">Примітки</label>
                <textarea name="notes" rows="3" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">{{ old('notes', $contract->notes) }}</textarea>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap gap-3">
        <a href="{{ route('admin.client.contracts.buyout.show', $contract) }}" class="border border-slate-700 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Скасувати</a>
        <button type="submit" class="bg-violet-700 px-5 py-2 text-sm font-semibold text-white hover:bg-violet-600">Зберегти умови</button>
    </div>
</form>
@endsection
