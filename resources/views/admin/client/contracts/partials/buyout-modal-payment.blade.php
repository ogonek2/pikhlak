@php
    $defaultAmount = (float) ($currentPeriod?->amount ?? $contract->monthly_amount ?? 0);
    $defaultCurrency = strtoupper($currentPeriod?->currency ?: ($contract->currency ?: 'USD'));
@endphp
<div id="modal-buyout-payment" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-4">
    <div class="w-full max-w-lg border border-slate-700 bg-slate-900 shadow-xl">
        <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
            <h3 class="text-base font-semibold text-white">Додати платіж по викупу</h3>
            <button type="button" data-close-modal class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form method="POST" action="{{ route('admin.client.contracts.buyout.payments.store', $contract) }}" class="space-y-4 p-4">
            @csrf
            <input type="hidden" name="payment_id" value="{{ $currentPeriod?->id }}">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs text-slate-400">Сума платежу *</label>
                    <input type="number" step="0.01" min="0.01" name="amount" required value="{{ $defaultAmount }}"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-slate-400">Дата платежу *</label>
                    <input type="datetime-local" name="paid_at" required value="{{ now()->format('Y-m-d\TH:i') }}"
                           class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs text-slate-400">Валюта *</label>
                    <select name="currency" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        @foreach ($currencies as $code => $label)
                            <option value="{{ $code }}" @selected($code === $defaultCurrency)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs text-slate-400">Примітка</label>
                    <textarea name="notes" rows="3" placeholder="Додайте опис до платежу"
                              class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white"></textarea>
                </div>
            </div>

            <div class="border border-amber-900/40 bg-amber-950/40 px-3 py-2 text-xs text-amber-100">
                Викуп буде перераховано, якщо платіж додано в інший платіжний період.
            </div>

            <div class="flex items-center justify-between gap-3 pt-1">
                <button type="button" data-close-modal class="border border-slate-600 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800">Закрити</button>
                <button type="submit" class="bg-violet-700 px-4 py-2 text-sm font-medium text-white hover:bg-violet-600">Підтвердити платіж</button>
            </div>
        </form>
    </div>
</div>
