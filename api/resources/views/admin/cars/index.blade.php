@extends('admin.layouts.app')
@section('title', 'Автомобили')
@section('content_class', 'p-0')
@section('content')
<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">Перечень всех авто</h1>
            <p class="text-xs text-slate-500">Общий каталог CRM · прогрев · клиентский бот</p>
        </div>
        <a href="{{ route('admin.cars.create') }}" class="bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500">+ Добавить авто</a>
    </div>
</div>

<form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-800 bg-slate-950 px-4 py-3">
    <input name="q" value="{{ $search }}" placeholder="Гос. номер / марка / VIN"
           class="min-w-[220px] flex-1 border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
    <select name="fleet_status" class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Фильтр по статусу флота</option>
        @foreach ($fleetStatuses as $key => $label)
            <option value="{{ $key }}" @selected($fleetStatus === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="status" class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Каталог (усі статуси)</option>
        @foreach ($catalogStatuses as $key => $label)
            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="border border-slate-600 bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-700">Найти</button>
</form>

<div class="w-full overflow-x-auto">
    <table class="w-full min-w-[1100px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-4 py-3">Автомобиль</th>
            <th class="px-4 py-3">Статус</th>
            <th class="px-4 py-3">Страховка</th>
            <th class="px-4 py-3">Клиент</th>
            <th class="px-4 py-3">Цена</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($cars as $car)
            @php
                $contract = $contracts->get($car->id);
                $client = $contract?->client;
                $ins = $client ? ($insurances->get($client->id)?->first()) : null;
                $statusClass = match ($car->fleet_status) {
                    'buyout' => 'bg-emerald-800 text-emerald-100',
                    'rent' => 'bg-cyan-900 text-cyan-100',
                    default => 'bg-rose-950 text-rose-100',
                };
            @endphp
            <tr class="bg-slate-950/40 hover:bg-slate-900/80">
                <td class="px-4 py-3">
                    <a href="{{ route('admin.cars.show', $car) }}" class="block">
                        <div class="font-medium text-white hover:text-emerald-400">{{ $car->make }} {{ $car->model }}@if($car->year) {{ $car->year }}@endif</div>
                        <div class="mt-1.5">
                            @include('admin.cars.partials.plate', ['car' => $car])
                        </div>
                    </a>
                </td>
                <td class="px-4 py-3">
                    <span class="inline-block px-2.5 py-1 text-xs font-medium {{ $statusClass }}">{{ $car->fleetStatusLabel() }}</span>
                </td>
                <td class="px-4 py-3 text-xs">
                    @if ($ins)
                        <div>
                            <span class="text-emerald-400">{{ $ins->valid_from?->format('d.m.Y') }}</span>
                            <span class="text-slate-600"> — </span>
                            <span class="text-slate-400">{{ $ins->valid_until?->format('d.m.Y') }}</span>
                        </div>
                        <div class="mt-0.5 text-slate-500">{{ $ins->provider }}</div>
                        @if ($ins->premium_amount)
                            <div class="text-slate-400">UAH {{ number_format((float) $ins->premium_amount, 2, '.', ',') }}</div>
                        @endif
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    @if ($client)
                        <a href="{{ route('admin.client.clients.show', $client) }}" class="text-sky-400 hover:underline">{{ $client->full_name }}</a>
                        @php $phone = $client->phones->firstWhere('is_primary') ?? $client->phones->first(); @endphp
                        @if ($phone)
                            <div class="text-xs text-slate-500">{{ $phone->phone }}</div>
                        @endif
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-slate-300">{{ $car->formattedPrice() }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-12 text-center text-slate-500">Автомобилей нет</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($cars->hasPages())
<div class="border-t border-slate-800 px-4 py-3">{{ $cars->links() }}</div>
@endif
@endsection
