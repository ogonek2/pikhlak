@extends('admin.layouts.app')
@section('title', 'Усі договори викупу')
@section('content_class', 'p-0')
@section('content')
<div class="border-b border-slate-800 bg-slate-900 px-4 py-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold">Усі договори викупу</h1>
            <p class="text-xs text-slate-500">Оренда з правом викупу</p>
        </div>
        <a href="{{ route('admin.client.contracts.buyout.create') }}"
           class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">Додати викуп</a>
    </div>
</div>

<form method="GET" class="flex flex-wrap items-center gap-2 border-b border-slate-800 bg-slate-950 px-4 py-3">
    <input name="q" value="{{ $search }}" placeholder="Гос. номер / клієнт / №"
           class="min-w-[220px] flex-1 border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
    <select name="filter" class="border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
        <option value="">Фільтр по</option>
        <option value="active" @selected($filter === 'active')>Активні</option>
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
    <table class="w-full min-w-[1200px] text-left text-sm">
        <thead class="bg-slate-900 text-[11px] uppercase tracking-wide text-slate-500">
        <tr>
            <th class="px-3 py-3">Викуп</th>
            <th class="px-3 py-3">Завершення</th>
            <th class="px-3 py-3">Автомобіль</th>
            <th class="px-3 py-3">Клієнт</th>
            <th class="px-3 py-3">Період</th>
            <th class="px-3 py-3">Нарахування</th>
            <th class="px-3 py-3">Платіж</th>
            <th class="px-3 py-3">Залишилось</th>
            <th class="px-3 py-3">Сумарно</th>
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
                $paid = (float) $contract->rentPayments->where('status', 'paid')->sum('amount')
                    + (float) $contract->downPayments->where('status', 'paid')->sum('amount');
                $due = (float) ($current && ! $current->isPaid() ? $current->amount : 0);
                $periodPaid = $current && $current->isPaid() ? (float) $current->amount : 0;
                $remaining = $current && ! $current->isPaid() ? -(float) $current->amount : 0;
                $total = (float) $contract->total_amount;
                $leftTotal = $total - $paid;
                $progress = $total > 0 ? min(100, ($paid / $total) * 100) : 0;
                $cur = strtoupper($contract->currency ?: 'USD');
            @endphp
            <tr class="bg-slate-950/40 hover:bg-slate-900/80">
                <td class="px-3 py-3">
                    <a href="{{ route('admin.client.contracts.buyout.show', $contract) }}" class="font-medium text-sky-400 hover:text-sky-300">
                        {{ $contract->contract_number ?: '#'.$contract->id }}
                    </a>
                    <div class="mt-0.5 text-xs text-slate-500">{{ $contract->rent_start?->format('d.m.Y') }}</div>
                </td>
                <td class="px-3 py-3 text-xs text-slate-300">
                    <div class="capitalize text-slate-400">{{ $contract->rent_end?->locale('uk')->isoFormat('dddd') ?: 'Не обрано' }}</div>
                    <div class="mt-0.5">{{ $contract->rent_end?->format('d.m.Y') ?: '—' }}</div>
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
                        <a href="{{ route('admin.client.clients.show', $client) }}" class="text-slate-200 hover:text-white">{{ $client->displayName() }}</a>
                        @if ($phone)
                            <div class="mt-0.5 text-xs text-slate-500">{{ $phone->phone }}</div>
                        @endif
                    @else
                        —
                    @endif
                </td>
                <td class="px-3 py-3 text-xs text-slate-300">
                    @if ($current?->period_start && $current?->period_end)
                        <div>{{ $current->period_start->format('d.m.Y') }}</div>
                        <div class="mt-0.5">{{ $current->period_end->format('d.m.Y') }}</div>
                    @else
                        <span class="text-slate-600">—</span>
                    @endif
                </td>
                <td class="px-3 py-3 text-amber-400">{{ $cur }} {{ number_format($due, 2, '.', ',') }}</td>
                <td class="px-3 py-3">
                    <div class="text-slate-200">{{ $cur }} {{ number_format((float) ($current?->amount ?? $contract->monthly_amount), 2, '.', ',') }}</div>
                    <div class="mt-0.5 text-xs text-emerald-400">{{ $cur }} {{ number_format($periodPaid, 2, '.', ',') }}</div>
                </td>
                <td class="px-3 py-3 {{ $remaining < 0 ? 'text-red-400' : 'text-emerald-400' }}">
                    {{ $remaining < 0 ? '' : '+' }}{{ $cur }} {{ number_format($remaining, 2, '.', ',') }}
                </td>
                <td class="px-3 py-3">
                    <div class="flex items-center gap-2">
                        <div class="h-10 w-10 shrink-0 rounded-full"
                             style="background: conic-gradient(#10b981 {{ $progress }}%, #1e293b 0);"
                             title="{{ number_format($progress, 0) }}%"></div>
                        <div class="text-xs">
                            <div class="text-slate-200">{{ $cur }} {{ number_format($total, 2, '.', ',') }}</div>
                            <div class="{{ $leftTotal > 0 ? 'text-red-400' : 'text-emerald-400' }}">
                                {{ $leftTotal > 0 ? '-' : '' }}{{ $cur }} {{ number_format(abs($leftTotal), 2, '.', ',') }}
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="px-4 py-10 text-center text-slate-500">Договорів викупу ще немає</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 bg-slate-900 px-4 py-3">
    <div class="text-xs text-slate-500">
        Записів: {{ $contracts->perPage() }} ·
        {{ $contracts->firstItem() ?? 0 }}–{{ $contracts->lastItem() ?? 0 }} of {{ $contracts->total() }}
    </div>
</div>
<div class="px-4 py-3">{{ $contracts->links() }}</div>
@endsection
