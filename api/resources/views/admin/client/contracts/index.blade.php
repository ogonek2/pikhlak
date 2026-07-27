@extends('admin.layouts.app')
@section('title', 'Усі договори оренди')
@section('content_class', 'p-0')
@section('content')
<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">Усі договори оренди</h1>
            <p class="text-xs text-slate-500">Активні та архівні договори чистої оренди</p>
        </div>
        <a href="{{ route('admin.client.contracts.rent.create') }}"
           class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">Додати оренду</a>
    </div>
</div>

<form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-800 bg-slate-950 px-4 py-3">
    <input name="q" value="{{ $search }}" placeholder="Гос. номер / клієнт / № договору"
           class="min-w-[220px] flex-1 border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
    <select name="filter" class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Фільтр по</option>
        <option value="active" @selected($filter === 'active')>Активні</option>
        <option value="unpaid" @selected($filter === 'unpaid')>З боргом</option>
    </select>
    <select name="status" class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Усі статуси</option>
        @foreach ($statuses as $key => $label)
            <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="border border-slate-600 bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-700">Знайти</button>
</form>

<div class="w-full overflow-x-auto">
    <table class="w-full min-w-[1100px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="w-10 px-3 py-3"></th>
            <th class="px-3 py-3">Оренда</th>
            <th class="px-3 py-3">Статус</th>
            <th class="px-3 py-3">Автомобіль</th>
            <th class="px-3 py-3">Клієнт</th>
            <th class="px-3 py-3">Платіж / період</th>
            <th class="px-3 py-3">Період</th>
            <th class="px-3 py-3">Очікуємо</th>
        </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
        @forelse ($contracts as $contract)
            @php
                $client = $contract->client;
                $phone = $client?->phones->firstWhere('is_primary') ?? $client?->phones->first();
                $current = $contract->rentPayments
                    ->whereIn('status', ['pending', 'overdue'])
                    ->sortBy('due_date')
                    ->first()
                    ?? $contract->rentPayments->sortByDesc('due_date')->first();
                $statusClass = match ($contract->status) {
                    'active' => 'text-emerald-400',
                    'completed' => 'text-sky-400',
                    'cancelled' => 'text-red-400',
                    default => 'text-slate-400',
                };
            @endphp
            <tr class="bg-slate-950/40 hover:bg-slate-900/80">
                <td class="px-3 py-3">
                    <input type="checkbox" name="ids[]" value="{{ $contract->id }}" form="bulk-form" class="border-slate-600 bg-slate-900">
                </td>
                <td class="px-3 py-3">
                    <a href="{{ route('admin.client.contracts.show', $contract) }}" class="font-medium text-sky-400 hover:text-sky-300">
                        {{ $contract->contract_number ?: '#'.$contract->id }}
                    </a>
                    <div class="mt-0.5 text-xs text-slate-500">{{ $contract->rent_start?->format('d.m.Y') ?: '—' }}</div>
                </td>
                <td class="px-3 py-3">
                    <div class="flex items-center gap-2 {{ $statusClass }}">
                        <span class="inline-block h-2 w-2 bg-current"></span>
                        <div>
                            <div class="text-xs capitalize">{{ $contract->visitDayLabel() }}</div>
                            <div class="text-xs text-slate-400">{{ $contract->rentTypeLabel() }}</div>
                        </div>
                    </div>
                </td>
                <td class="px-3 py-3">
                    <div class="text-slate-200">{{ $contract->displayCarTitle() }}</div>
                    <div class="mt-1">
                        @include('admin.cars.partials.plate', [
                            'plate' => $contract->displayPlateRaw(),
                            'formatted' => $contract->displayPlateFormatted(),
                        ])
                    </div>
                </td>
                <td class="px-3 py-3">
                    @if ($client)
                        <a href="{{ route('admin.client.clients.show', $client) }}" class="text-slate-200 hover:text-white">
                            {{ $client->displayName() }}
                        </a>
                        @if ($phone)
                            <div class="mt-0.5 text-xs text-slate-500">{{ $phone->phone }}</div>
                        @endif
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-3 py-3 text-slate-200">
                    {{ $contract->money($contract->monthly_amount) }}
                </td>
                <td class="px-3 py-3 text-xs text-slate-300">
                    @if ($current?->period_start && $current?->period_end)
                        <div class="flex items-center gap-1">
                            <span class="text-slate-500">◷</span>
                            {{ $current->period_start->format('d.m.Y') }}
                        </div>
                        <div class="mt-1 flex items-center gap-1">
                            <span class="text-slate-500">◷</span>
                            {{ $current->period_end->format('d.m.Y') }}
                        </div>
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-3 py-3">
                    @if ($current && $current->isPaid())
                        <span class="inline-flex bg-emerald-900/60 px-2 py-1 text-xs font-medium text-emerald-300">Оплачено</span>
                    @elseif ($current && in_array($current->status, ['pending', 'overdue'], true))
                        <span class="text-amber-300">{{ $contract->money($current->amount, $current->currency) }}</span>
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-10 text-center text-slate-500">Договорів оренди ще немає</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 bg-slate-900 px-4 py-3">
    <form id="bulk-form" method="GET" action="{{ route('admin.client.contracts.index') }}">
        <button type="button" disabled class="cursor-not-allowed bg-violet-900/50 px-4 py-2 text-sm text-violet-300/60">
            Дії з вибраними
        </button>
    </form>
    <div class="text-xs text-slate-500">
        Записів: {{ $contracts->perPage() }} ·
        {{ $contracts->firstItem() ?? 0 }}–{{ $contracts->lastItem() ?? 0 }} of {{ $contracts->total() }}
    </div>
</div>

<div class="px-4 py-3">{{ $contracts->links() }}</div>
@endsection
