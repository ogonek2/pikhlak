@extends('admin.layouts.app')
@section('title', $client->displayName())
@section('content_class', 'p-0')
@section('content')
@php
    $tabs = [
        'information' => 'Інформація',
        'files' => 'Файли',
        'finances' => 'Фінанси',
    ];
    $phone = $client->primaryPhone();
    $photo = $client->primaryPhotoUrl();
    $statusClass = match ($client->status) {
        'active' => 'bg-emerald-800 text-emerald-100',
        'paused' => 'bg-amber-900 text-amber-100',
        'completed' => 'bg-sky-900 text-sky-100',
        default => 'bg-slate-800 text-slate-300',
    };
@endphp

<div class="flex flex-wrap items-center gap-1 border-b border-slate-800 bg-slate-900 px-3 py-2">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.client.clients.show', [$client, 'tab' => $key]) }}"
           class="px-4 py-2 text-sm font-medium {{ $tab === $key ? 'bg-violet-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
            {{ $label }}
        </a>
    @endforeach
    <div class="ml-auto flex gap-2">
        <a href="{{ route('admin.client.clients.index') }}" class="px-3 py-2 text-xs text-slate-500 hover:text-white">← Список</a>
        <a href="{{ route('admin.client.clients.edit', $client) }}" class="bg-violet-700 px-3 py-2 text-xs font-medium text-white hover:bg-violet-600">Редагувати</a>
    </div>
</div>

<div class="grid min-h-[calc(100vh-8rem)] lg:grid-cols-[280px_1fr]">
    <aside class="border-r border-slate-800 bg-slate-900/80 p-4">
        <div class="aspect-[4/5] w-full overflow-hidden border border-slate-800 bg-slate-950">
            @if ($photo)
                <img src="{{ $photo }}" alt="" class="h-full w-full object-cover">
            @else
                <div class="flex h-full items-center justify-center text-xs text-slate-600">Немає фото</div>
            @endif
        </div>

        <h2 class="mt-3 text-lg font-semibold text-white">{{ $client->shortName() }}</h2>
        @if ($phone)
            <div class="mt-1 text-sm text-slate-400">{{ $phone->phone }}</div>
        @endif

        <div class="mt-3 text-xs text-slate-500">Поточний статус</div>
        <span class="mt-1 inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium {{ $statusClass }}">
            <span class="h-1.5 w-1.5 bg-current"></span>
            {{ $client->statusLabel() }}
        </span>

        <dl class="mt-4 space-y-2 border-t border-slate-800 pt-3 text-xs">
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Логін</dt><dd class="text-right text-slate-200">{{ $phone?->phone ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Повне імʼя</dt><dd class="max-w-[150px] text-right text-slate-200">{{ $client->displayName() }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Зареєстрований</dt><dd class="max-w-[150px] text-right text-slate-200">{{ $client->address_registered ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Проживає</dt><dd class="max-w-[150px] text-right text-slate-200">{{ $client->address_residence ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Паспорт</dt><dd class="text-right font-mono text-slate-200">{{ $client->passport_number ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Паспорт видано</dt><dd class="max-w-[150px] text-right text-slate-200">{{ $client->passport_issued_by ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">ІПН</dt><dd class="text-right font-mono text-slate-200">{{ $client->tax_id ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Права</dt><dd class="text-right font-mono text-slate-200">{{ $client->driver_license ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Дата народження</dt><dd class="text-right text-slate-200">{{ $client->birth_date?->format('d.m.Y') ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Досвід у таксі</dt><dd class="text-right text-slate-200">{{ $client->taxi_experience_years !== null ? $client->taxi_experience_years.' р.' : '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Знання міста</dt><dd class="text-right text-slate-200">{{ $client->cityKnowledgeLabel() }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Email</dt><dd class="max-w-[150px] truncate text-right text-slate-200">{{ $client->email ?: '—' }}</dd></div>
        </dl>

        <div class="mt-4 flex flex-col gap-2">
            <a href="{{ route('admin.client.clients.edit', $client) }}" class="bg-violet-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-violet-600">Редагувати клієнта</a>
            <a href="{{ route('admin.client.contracts.rent.create', ['client_id' => $client->id]) }}" class="border border-emerald-700 px-3 py-2 text-center text-sm text-emerald-300 hover:bg-emerald-950">+ Договір оренди</a>
            <a href="{{ route('admin.client.contracts.buyout.create', ['client_id' => $client->id]) }}" class="border border-violet-700 px-3 py-2 text-center text-sm text-violet-300 hover:bg-violet-950">+ Договір викупу</a>
            <form method="POST" action="{{ route('admin.client.clients.destroy', $client) }}" onsubmit="return confirm('Видалити клієнта?')">
                @csrf @method('DELETE')
                <button type="submit" class="w-full border border-red-700 px-3 py-2 text-sm text-red-400 hover:bg-red-950">Видалити</button>
            </form>
        </div>
    </aside>

    <section class="bg-slate-950 p-4">
        @if ($tab === 'information')
            @include('admin.client.clients.partials.tab-information')
        @elseif ($tab === 'files')
            @include('admin.client.clients.partials.tab-files')
        @else
            @include('admin.client.clients.partials.tab-finances')
        @endif
    </section>
</div>
@endsection
