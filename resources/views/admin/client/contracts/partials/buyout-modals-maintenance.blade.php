@php
    $defaultCurrency = strtoupper($contract->deposit_currency ?: ($contract->currency ?: 'UAH'));
@endphp
<div id="modal-to-balance" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4">
    <div class="w-full max-w-md border border-slate-700 bg-slate-900 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="text-base font-semibold text-white">Поповнити Баланс ТО</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form method="POST" action="{{ route('admin.client.contracts.buyout.to-balance.store', $contract) }}" class="space-y-4 p-4">
            @csrf
            <div>
                <label class="mb-1 block text-xs text-slate-400">Сума *</label>
                <input type="number" step="0.01" min="0.01" name="amount" required value="{{ (float) ($contract->deposit_amount ?: 0) }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Дата *</label>
                <input type="datetime-local" name="paid_at" required value="{{ now()->format('Y-m-d\TH:i') }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Валюта *</label>
                <select name="currency" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($currencies as $code => $label)
                        <option value="{{ $code }}" @selected($code === $defaultCurrency)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Примітка</label>
                <textarea name="notes" rows="2" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"
                          placeholder="Поповнення Балансу ТО"></textarea>
            </div>
            <div class="flex justify-between gap-3">
                <button type="button" data-close-modal class="border border-slate-600 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Закрити</button>
                <button type="submit" class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">Підтвердити</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-add-maintenance" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4">
    <div class="w-full max-w-md border border-slate-700 bg-slate-900 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="text-base font-semibold text-white">Додати запис ТО</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form method="POST" action="{{ route('admin.client.contracts.buyout.maintenances.store', $contract) }}" class="space-y-4 p-4">
            @csrf
            <div>
                <label class="mb-1 block text-xs text-slate-400">Назва *</label>
                <input name="title" required value="Планове ТО" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Тип *</label>
                <select name="type" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($maintenanceTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs text-slate-400">Дата</label>
                    <input type="date" name="scheduled_at" value="{{ now()->format('Y-m-d') }}"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-400">Пробіг</label>
                    <input type="number" min="0" name="mileage_at" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Орієнтовна вартість</label>
                <input type="number" step="0.01" min="0" name="cost" value="0"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Примітка</label>
                <textarea name="notes" rows="2" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
            </div>
            <div class="flex justify-between gap-3">
                <button type="button" data-close-modal class="border border-slate-600 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Закрити</button>
                <button type="submit" class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">Додати</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-complete-maintenance" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4">
    <div class="w-full max-w-md border border-slate-700 bg-slate-900 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="text-base font-semibold text-white">Виконати ТО</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form id="complete-maintenance-form" method="POST" action="#" class="space-y-4 p-4">
            @csrf
            <p class="text-sm text-slate-400">Запис: <span id="complete-maintenance-title" class="text-white">—</span></p>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Вартість *</label>
                <input type="number" step="0.01" min="0" name="cost" id="complete-maintenance-cost" required value="0"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Дата виконання *</label>
                <input type="date" name="completed_at" required value="{{ now()->format('Y-m-d') }}"
                       class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
            </div>
            <label class="flex items-start gap-2 text-sm text-slate-300">
                <input type="checkbox" name="charge_balance" value="1" checked class="mt-0.5 border-slate-600 bg-slate-950">
                <span>Списати з Балансу ТО (доступно {{ $contract->money($contract->toBalanceRemaining()) }})</span>
            </label>
            <div>
                <label class="mb-1 block text-xs text-slate-400">Примітка</label>
                <textarea name="notes" rows="2" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
            </div>
            <div class="flex justify-between gap-3">
                <button type="button" data-close-modal class="border border-slate-600 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Закрити</button>
                <button type="submit" class="bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-600">Виконати</button>
            </div>
        </form>
    </div>
</div>
