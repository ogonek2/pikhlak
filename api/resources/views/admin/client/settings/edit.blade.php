@extends('admin.layouts.app')
@section('title', 'Настройки портала')
@section('content')
<div class="mb-6">
    <a href="{{ route('admin.client.dashboard') }}" class="text-sm text-slate-500 hover:text-sky-400">← Дашборд</a>
    <h1 class="mt-2 text-2xl font-bold">Настройки клиентского портала</h1>
    <p class="mt-1 text-sm text-slate-500">Курс валют и шаблон счёта PDF</p>
</div>

<form method="POST" action="{{ route('admin.client.settings.update') }}" class="mx-auto max-w-4xl space-y-6">
    @csrf
    @method('PUT')

    <section class="rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h2 class="font-semibold">Курс доллара</h2>
        <p class="mt-1 text-xs text-slate-500">Используется для конвертации грн ↔ $ в боте и счетах</p>
        <div class="mt-4 max-w-xs">
            <label class="mb-1 block text-xs text-slate-500">1 USD = … UAH</label>
            <input type="number" step="0.01" min="0.01" name="usd_uah_rate" value="{{ old('usd_uah_rate', $usdRate) }}" required
                   class="w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 text-white">
        </div>
    </section>

    <section class="rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h2 class="font-semibold">Шаблон счёта (PDF)</h2>
        <p class="mt-1 text-xs text-slate-500">
            HTML-шаблон. Плейсхолдеры:
            <code class="text-slate-400">@{{client_name}}</code>,
            <code class="text-slate-400">@{{vehicle}}</code>,
            <code class="text-slate-400">@{{invoice_number}}</code>,
            <code class="text-slate-400">@{{due_date}}</code>,
            <code class="text-slate-400">@{{amount}}</code>,
            <code class="text-slate-400">@{{amount_dual}}</code>,
            <code class="text-slate-400">@{{payment_url}}</code>,
            <code class="text-slate-400">@{{date}}</code>
        </p>
        <textarea name="invoice_template" rows="22"
                  class="mt-4 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-slate-200">{{ old('invoice_template', $invoiceTemplate) }}</textarea>
    </section>

    <button type="submit" class="rounded-lg bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-500">
        Сохранить
    </button>
</form>
@endsection
