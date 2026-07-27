@extends('admin.layouts.app')
@section('title', $pageTitle ?? 'Клієнти')
@section('content_class', 'p-0')
@section('content')
<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">{{ $pageTitle ?? 'Усі клієнти' }}</h1>
            <p class="text-xs text-slate-500">База клієнтів CRM · оренда · викуп</p>
        </div>
        <a href="{{ route('admin.client.clients.create') }}"
           class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">+ Додати клієнта</a>
        <a href="{{ route('admin.client.contracts.rent.create') }}"
           class="border border-violet-600 px-4 py-2 text-sm font-medium text-violet-300 hover:bg-violet-950">+ Договір оренди</a>
    </div>
</div>

<form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-800 bg-slate-950 px-4 py-3">
    @if ($mode ?? null)
        <input type="hidden" name="mode" value="{{ $mode }}">
    @endif
    <input name="q" value="{{ $search }}" placeholder="Прізвище / телефон / паспорт"
           class="min-w-[220px] flex-1 border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
    <select name="status" class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Фільтр за статусом</option>
        @foreach ($statuses as $key => $label)
            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="border border-slate-600 bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-700">Знайти</button>
</form>

<div class="w-full overflow-x-auto">
    <table class="w-full min-w-[1000px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-4 py-3">Клієнт</th>
            <th class="px-4 py-3">Статус</th>
            <th class="px-4 py-3">Автомобіль</th>
            <th class="px-4 py-3">Паспорт</th>
            <th class="px-4 py-3">Права</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($clients as $client)
            @php
                $phone = $client->phones->firstWhere('is_primary') ?? $client->phones->first();
                $vehicle = $client->vehicles->firstWhere('is_current') ?? $client->vehicles->first();
                $statusClass = match ($client->status) {
                    'active' => 'bg-emerald-800 text-emerald-100',
                    'paused' => 'bg-amber-900 text-amber-100',
                    'completed' => 'bg-sky-900 text-sky-100',
                    default => 'bg-slate-800 text-slate-300',
                };
            @endphp
            <tr class="bg-slate-950/40 hover:bg-slate-900/80">
                <td class="px-4 py-3">
                    <a href="{{ route('admin.client.clients.show', $client) }}" class="font-medium text-white hover:text-emerald-400">
                        {{ $client->shortName() }}
                    </a>
                    @if ($phone)
                        <div class="mt-0.5 text-xs text-slate-500">{{ $phone->phone }}</div>
                    @endif
                </td>
                <td class="px-4 py-3">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium {{ $statusClass }}">
                        <span class="h-1.5 w-1.5 bg-current opacity-80"></span>
                        {{ $client->statusLabel() }}
                    </span>
                </td>
                <td class="px-4 py-3">
                    @if ($vehicle)
                        <div class="text-slate-200">{{ $vehicle->make }} {{ $vehicle->model }}</div>
                        <div class="mt-1">
                            @include('admin.cars.partials.plate', [
                                'plate' => $vehicle->plate_number,
                                'formatted' => $vehicle->plate_number,
                            ])
                        </div>
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    @if ($client->passport_number)
                        <span class="inline-block border border-slate-700 bg-slate-900 px-2 py-1 font-mono text-xs text-slate-300">{{ $client->passport_number }}</span>
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-4 py-3">
                    @if ($client->driver_license)
                        <span class="inline-block border border-slate-700 bg-slate-900 px-2 py-1 font-mono text-xs text-slate-300">{{ $client->driver_license }}</span>
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-4 py-12 text-center text-slate-500">Клієнтів немає</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@if ($clients->hasPages())
<div class="border-t border-slate-800 px-4 py-3">{{ $clients->links() }}</div>
@endif
@endsection
