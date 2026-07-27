@extends('admin.layouts.app')
@section('title', $car->title())
@section('content_class', 'p-0')
@section('content')
@php
    $tabs = [
        'information' => 'Інформація',
        'files' => 'Файли',
        'payments' => 'Платежі',
    ];
    $gallery = $car->media->where('kind', 'gallery')->values();
    if ($gallery->isEmpty()) {
        $gallery = $car->media->where('type', 'image')->values();
    }
    $docs = $car->media->whereIn('kind', ['tech_passport', 'document'])->values();
    $photo = $car->primaryPhotoUrl();
    $bodyLabel = config('cars.body_types.'.$car->spec('body_type'), $car->spec('body_type'));
    $trLabel = config('cars.transmissions.'.$car->spec('transmission'), $car->spec('transmission'));
@endphp

{{-- Top tabs --}}
<div class="flex flex-wrap items-center gap-1 border-b border-slate-800 bg-slate-900 px-3 py-2">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.cars.show', [$car, 'tab' => $key]) }}"
           class="px-4 py-2 text-sm font-medium {{ $tab === $key ? 'bg-violet-600 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
            {{ $label }}
        </a>
    @endforeach
    <div class="ml-auto flex gap-2">
        <a href="{{ route('admin.cars.index') }}" class="px-3 py-2 text-xs text-slate-500 hover:text-white">← Список</a>
        <a href="{{ route('admin.cars.edit', [$car, 'tab' => $tab === 'files' ? 'media' : 'info']) }}" class="bg-violet-700 px-3 py-2 text-xs font-medium text-white hover:bg-violet-600">Редагувати</a>
    </div>
</div>

<div class="grid min-h-[calc(100vh-8rem)] lg:grid-cols-[280px_1fr]">
    {{-- Left summary --}}
    <aside class="border-r border-slate-800 bg-slate-900/80 p-4">
        <div class="aspect-[4/5] w-full overflow-hidden border border-slate-800 bg-slate-950">
            @if ($photo)
                <img src="{{ $photo }}" alt="" class="h-full w-full object-cover">
            @else
                <div class="flex h-full items-center justify-center text-xs text-slate-600">Немає фото</div>
            @endif
        </div>

        <h2 class="mt-3 text-lg font-semibold text-white">{{ $car->make }} {{ $car->model }}@if($car->year) - {{ $car->year }}@endif</h2>
        <div class="mt-2">@include('admin.cars.partials.plate', ['car' => $car])</div>

        <div class="mt-3 text-xs text-slate-500">Поточний статус</div>
        @php
            $statusClass = match ($car->fleet_status) {
                'buyout' => 'bg-emerald-800 text-emerald-100',
                'rent' => 'bg-cyan-900 text-cyan-100',
                default => 'bg-rose-950 text-rose-100',
            };
        @endphp
        <span class="mt-1 inline-block px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $car->fleetStatusLabel() }}</span>

        @if ($client)
        <div class="mt-4 border-t border-slate-800 pt-3">
            <div class="text-[10px] uppercase tracking-wide text-slate-500">Водій / клієнт</div>
            <a href="{{ route('admin.client.clients.show', $client) }}" class="mt-1 block text-sm text-sky-400 hover:underline">{{ $client->full_name }}</a>
            @php $phone = $client->phones->firstWhere('is_primary') ?? $client->phones->first(); @endphp
            @if ($phone)
                <div class="text-xs text-slate-500">{{ $phone->phone }}</div>
            @endif
        </div>
        @endif

        <dl class="mt-4 space-y-2 border-t border-slate-800 pt-3 text-xs">
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Техпаспорт</dt><dd class="text-right text-slate-200">{{ $car->spec('tech_passport_number') ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">VIN</dt><dd class="max-w-[140px] truncate text-right font-mono text-slate-200" title="{{ $car->vin }}">{{ $car->vin ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Рік</dt><dd class="text-slate-200">{{ $car->year ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Місце</dt><dd class="text-slate-200">{{ $car->spec('location') ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">КПП</dt><dd class="text-slate-200">{{ $trLabel ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Обʼєм</dt><dd class="text-slate-200">{{ $car->spec('engine_volume') ?: $car->spec('engine') ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Пробіг</dt><dd class="text-slate-200">{{ $car->spec('mileage') ? $car->spec('mileage').' '.($car->spec('mileage_unit') ?: 'км') : '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Колір</dt><dd class="text-slate-200">{{ $car->spec('color') ?: '—' }}</dd></div>
            <div class="flex justify-between gap-2"><dt class="text-slate-500">Кузов</dt><dd class="text-slate-200">{{ $bodyLabel ?: '—' }}</dd></div>
        </dl>

        <div class="mt-4 flex flex-col gap-2">
            <a href="{{ route('admin.cars.edit', [$car, 'tab' => $tab === 'files' ? 'media' : 'info']) }}" class="bg-violet-700 px-3 py-2 text-center text-sm font-medium text-white hover:bg-violet-600">Редагувати</a>
            @if (($car->fleet_status ?? 'at_base') !== 'at_base')
                <form method="POST" action="{{ route('admin.cars.release-to-base', $car) }}"
                      onsubmit="return confirm('Розірвати активні договори і повернути авто на базу?')">
                    @csrf
                    <button type="submit" class="w-full border border-amber-600 px-3 py-2 text-sm text-amber-300 hover:bg-amber-950">Повернути на базу</button>
                </form>
            @endif
            <form method="POST" action="{{ route('admin.cars.destroy', $car) }}" onsubmit="return confirm('Видалити авто?')">
                @csrf @method('DELETE')
                <button type="submit" class="w-full border border-red-700 px-3 py-2 text-sm text-red-400 hover:bg-red-950">Видалити</button>
            </form>
        </div>
    </aside>

    {{-- Right content --}}
    <section class="bg-slate-950 p-4">
        @if ($tab === 'information')
            @include('admin.cars.partials.tab-information')
        @elseif ($tab === 'files')
            @include('admin.cars.partials.tab-files', ['gallery' => $gallery, 'docs' => $docs])
        @else
            @include('admin.cars.partials.tab-payments')
        @endif
    </section>
</div>
@endsection
