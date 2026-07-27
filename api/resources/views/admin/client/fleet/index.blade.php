@extends('admin.layouts.app')
@section('title', 'Автомобили')
@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold">Автомобили</h1>
        <p class="mt-1 text-sm text-slate-500">Единый каталог: на базе, в аренде и на выкупе</p>
    </div>
    <a href="{{ route('admin.cars.create') }}" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-medium text-white hover:bg-sky-500">
        Добавить авто
    </a>
</div>

<form method="GET" class="mb-4 flex flex-wrap gap-3">
    <input type="text" name="q" value="{{ $search }}" placeholder="Гос. номер / марка / модель"
           class="w-64 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
    <select name="fleet_status" class="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Фильтр по статусу</option>
        @foreach ($fleetStatuses as $key => $label)
            <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-700">Найти</button>
</form>

<div class="overflow-hidden rounded-xl border border-slate-800">
    <table class="w-full text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-4 py-3">Автомобиль</th>
            <th class="px-4 py-3">Статус</th>
            <th class="px-4 py-3">Страховка</th>
            <th class="px-4 py-3">Клиент</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($cars as $car)
            @php
                $contract = $contracts->get($car->id);
                $client = $contract?->client;
                $plate = $contract?->vehicle?->plate_number ?? $car->plateFromFleet();
                $insList = $client ? ($insurances->get($client->id) ?? collect()) : collect();
                $ins = $insList->first();
                $statusClass = match ($car->fleet_status) {
                    'buyout' => 'bg-emerald-500/20 text-emerald-300',
                    'rent' => 'bg-sky-500/20 text-sky-300',
                    default => 'bg-rose-900/40 text-rose-200',
                };
            @endphp
            <tr class="bg-slate-900/30 hover:bg-slate-900/60">
                <td class="px-4 py-3">
                    <div class="font-medium text-white">{{ $car->title() }}</div>
                    <div class="mt-0.5 font-mono text-xs text-slate-400">{{ $plate ?: '—' }}</div>
                </td>
                <td class="px-4 py-3">
                    <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $statusClass }}">
                        {{ $car->fleetStatusLabel() }}
                    </span>
                </td>
                <td class="px-4 py-3 text-xs">
                    @if ($ins)
                        <div>
                            <span class="text-emerald-400">{{ $ins->valid_from?->format('d.m.Y') }}</span>
                            <span class="text-slate-500"> — </span>
                            <span class="text-slate-400">{{ $ins->valid_until?->format('d.m.Y') }}</span>
                        </div>
                        <div class="mt-0.5 text-slate-500">{{ $ins->provider }}</div>
                        @if ($ins->premium_amount)
                            <div class="text-slate-400">{{ number_format((float) $ins->premium_amount, 2, '.', ' ') }} UAH</div>
                        @endif
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    @if ($client)
                        <a href="{{ route('admin.client.clients.show', $client) }}" class="font-medium text-sky-400 hover:underline">
                            {{ $client->full_name }}
                        </a>
                        @php $phone = $client->phones->firstWhere('is_primary') ?? $client->phones->first(); @endphp
                        @if ($phone)
                            <div class="mt-0.5 text-xs text-slate-500">{{ $phone->phone }}</div>
                        @endif
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="px-4 py-10 text-center text-slate-500">Автомобилей пока нет</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($cars->hasPages())
<div class="mt-4">{{ $cars->links() }}</div>
@endif
@endsection
