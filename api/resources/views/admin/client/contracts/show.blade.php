@extends('admin.layouts.app')
@section('title', 'Договір '.$contract->contract_number)
@section('content_class', 'p-0')
@section('content')
@php
    $tabs = [
        'periods' => 'Періоди оренди',
        'deposit' => 'Застава',
        'fines' => 'Штрафи',
    ];
    $statusClass = match ($contract->status) {
        'active' => 'bg-emerald-800 text-emerald-100',
        'completed' => 'bg-sky-900 text-sky-100',
        'cancelled' => 'bg-red-900 text-red-100',
        default => 'bg-slate-800 text-slate-300',
    };
    $phone = $client?->phones->firstWhere('is_primary') ?? $client?->phones->first();
    $photo = $client?->primaryPhotoUrl();
    $carThumb = $contract->car?->primaryPhotoUrl();
@endphp

<div class="grid min-h-[calc(100vh-4rem)] lg:grid-cols-[300px_1fr]">
    {{-- Left sidebar --}}
    <aside class="border-r border-slate-800 bg-slate-900/90 p-4">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <a href="{{ route('admin.client.contracts.show', $contract) }}" class="text-lg font-semibold text-sky-400 hover:text-sky-300">
                    {{ $contract->contract_number ?: '#'.$contract->id }}
                </a>
                <div class="mt-0.5 text-xs text-slate-500">{{ $contract->rent_start?->format('d.m.Y') }}</div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium {{ $statusClass }}">
                <span class="h-1.5 w-1.5 bg-current"></span>
                {{ $contract->statusLabel() }}
            </span>
        </div>

        <div class="mt-5 border-t border-slate-800 pt-4">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Детальніше про умови оренди</div>
            <div class="mt-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <div class="text-xl font-semibold text-white">{{ $contract->money($contract->monthly_amount) }}</div>
                    <div class="text-xs text-slate-500">Вартість за день: {{ $contract->money($contract->dailyRate()) }}</div>
                </div>
                <span class="bg-amber-900/50 px-2 py-1 text-[11px] text-amber-200">Оплата за період</span>
            </div>

            <dl class="mt-4 space-y-2 text-xs">
                <div class="flex justify-between gap-2"><dt class="text-slate-500">День візиту</dt><dd class="text-slate-200 capitalize">{{ $contract->visitDayLabel() }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Тип оплати</dt><dd class="text-slate-200">{{ $contract->rentTypeLabel() }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Термін оренди</dt><dd class="text-slate-200">{{ $contract->periodLabel() }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Тривалість</dt><dd class="text-slate-200">{{ $contract->durationDays() }} дн.</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Загальна сума</dt><dd class="text-slate-200">{{ $contract->money($contract->total_amount) }}</dd></div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Примітка</dt>
                    <dd class="max-w-[160px] text-right text-slate-400">{{ $contract->notes ?: 'Замітку не додано' }}</dd>
                </div>
            </dl>
        </div>

        <div class="mt-5 border-t border-slate-800 pt-4">
            <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Клієнт</div>
            <div class="mt-3 flex gap-3">
                <div class="h-14 w-14 shrink-0 overflow-hidden border border-slate-800 bg-slate-950">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center text-[10px] text-slate-600">ID</div>
                    @endif
                </div>
                <div class="min-w-0">
                    @if ($client)
                        <a href="{{ route('admin.client.clients.show', $client) }}" class="font-medium text-white hover:text-sky-400">
                            {{ $client->displayName() }}
                        </a>
                        @if ($phone)
                            <div class="mt-1 text-xs text-slate-400">{{ $phone->phone }}</div>
                        @endif
                    @else
                        <span class="text-slate-500">—</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-5 border-t border-slate-800 pt-4">
            <div class="flex items-center justify-between">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Автомобіль</div>
                @if ($contract->status === 'active')
                    <form method="POST" action="{{ route('admin.client.contracts.terminate', $contract) }}"
                          onsubmit="return confirm('Відвʼязати авто від клієнта та зупинити оренду?')">
                        @csrf
                        <input type="hidden" name="reason" value="cancelled">
                        <button type="submit" title="Відвʼязати авто" class="text-red-400 hover:text-red-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="square" stroke-width="1.8" d="M13 7l5 5-5 5M4 12h14M9 4H5v16h4"/></svg>
                        </button>
                    </form>
                @endif
            </div>
            <div class="mt-3 flex gap-3">
                <div class="h-14 w-20 shrink-0 overflow-hidden border border-slate-800 bg-slate-950">
                    @if ($carThumb)
                        <img src="{{ $carThumb }}" alt="" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full items-center justify-center text-[10px] text-slate-600">Авто</div>
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="font-medium text-white">{{ $contract->displayCarTitle() }}</div>
                    <div class="mt-1">
                        @include('admin.cars.partials.plate', [
                            'plate' => $contract->displayPlateRaw(),
                            'formatted' => $contract->displayPlateFormatted(),
                        ])
                    </div>
                </div>
            </div>
        </div>

        @if ($contract->status === 'active')
            <form method="POST" action="{{ route('admin.client.contracts.terminate', $contract) }}"
                  class="mt-6 border border-red-900/60 bg-red-950/40 p-3"
                  onsubmit="return confirm('Зупинити оренду? Авто буде повернуто на базу.')">
                @csrf
                <input type="hidden" name="reason" value="cancelled">
                <label class="flex cursor-pointer items-start gap-2 text-sm text-red-200">
                    <input type="checkbox" required class="mt-0.5 border-red-700 bg-red-950">
                    <span>Зупинити оренду? Підтвердіть ваші дії</span>
                </label>
                <button type="submit" class="mt-3 w-full bg-red-800 px-3 py-2 text-sm font-medium text-white hover:bg-red-700">
                    Підтвердити зупинку
                </button>
            </form>
        @endif

        <div class="mt-4 text-[11px] text-slate-600">
            Оренду створено: {{ $contract->created_at?->format('d.m.Y, H:i') }} (ID: {{ $contract->id }})
        </div>

        <a href="{{ route('admin.client.contracts.index') }}" class="mt-4 inline-block text-xs text-slate-500 hover:text-white">← Усі договори</a>
    </aside>

    {{-- Right panel --}}
    <section class="bg-slate-950">
        <div class="flex flex-wrap items-center gap-1 border-b border-slate-800 bg-slate-900 px-3 py-2">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin.client.contracts.show', [$contract, 'tab' => $key]) }}"
                   class="px-4 py-2 text-sm font-medium {{ $tab === $key ? 'bg-sky-700 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                    {{ $label }}
                    @if ($key === 'deposit' && $contract->depositPaidTotal() > 0)
                        <span class="ml-1 inline-block h-1.5 w-1.5 bg-emerald-400"></span>
                    @endif
                </a>
            @endforeach
            <div class="ml-auto">
                <span class="border border-slate-700 px-3 py-1.5 text-xs text-slate-500">Файли</span>
            </div>
        </div>

        <div class="p-4">
            @if ($tab === 'periods')
                @include('admin.client.contracts.partials.tab-periods')
            @elseif ($tab === 'deposit')
                @include('admin.client.contracts.partials.tab-deposit')
            @else
                <div class="border border-slate-800 bg-slate-900/50 px-4 py-10 text-center text-sm text-slate-500">
                    Штрафів ще немає
                </div>
            @endif
        </div>
    </section>
</div>

@include('admin.client.contracts.partials.modal-period-payment')
@include('admin.client.contracts.partials.modal-deposit-payment')
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-open-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-open-modal');
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        const amount = btn.getAttribute('data-amount');
        const paymentId = btn.getAttribute('data-payment-id');
        if (amount) {
            const amountInput = modal.querySelector('[name="amount"]');
            if (amountInput) amountInput.value = amount;
        }
        if (paymentId) {
            const pid = modal.querySelector('[name="payment_id"]');
            if (pid) pid.value = paymentId;
        }
    });
});
function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => closeModal(btn.closest('[data-modal]')));
});
document.querySelectorAll('[data-modal]').forEach((modal) => {
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal(modal);
    });
});
</script>
@endpush
