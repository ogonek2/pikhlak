@extends('admin.layouts.app')
@section('title', $isCreate ? 'Новий клієнт' : 'Редагувати клієнта')
@section('content_class', 'p-0')
@section('content')
@php
    $phone = $client->exists ? ($client->phones->firstWhere('is_primary') ?? $client->phones->first()) : null;
    $lastName = old('last_name', $client->last_name);
    $firstName = old('first_name', $client->first_name);
    $patronymic = old('patronymic', $client->patronymic);
    if ($client->exists && ! $lastName && ! $firstName && $client->full_name) {
        $parts = preg_split('/\s+/u', trim($client->full_name), 3) ?: [];
        $lastName = $parts[0] ?? '';
        $firstName = $parts[1] ?? '';
        $patronymic = $parts[2] ?? '';
    }
@endphp

<div class="border-b border-slate-800 bg-slate-900 px-3 py-2">
    <a href="{{ $client->exists ? route('admin.client.clients.show', $client) : route('admin.client.clients.index') }}" class="text-xs text-slate-500 hover:text-white">← Назад</a>
    <h1 class="text-lg font-bold">{{ $isCreate ? 'Новий клієнт' : $client->displayName() }}</h1>
</div>

<form method="POST"
      action="{{ $isCreate ? route('admin.client.clients.store') : route('admin.client.clients.update', $client) }}"
      id="client-create-form"
      class="p-3">
    @csrf
    @unless ($isCreate) @method('PUT') @endunless
    <input type="hidden" name="return_tab" value="information">

    <div class="grid gap-3 xl:grid-cols-3">
        <div class="space-y-3 xl:col-span-2">
            <section class="border border-slate-800 bg-slate-900 p-3">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Дані клієнта</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Телефон *</label>
                        <input name="primary_phone" value="{{ old('primary_phone', $phone?->phone) }}" required placeholder="+380..."
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Email</label>
                        <input name="email" type="email" value="{{ old('email', $client->email) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Прізвище *</label>
                        <input name="last_name" value="{{ $lastName }}" required
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Імʼя *</label>
                        <input name="first_name" value="{{ $firstName }}" required
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-slate-500">По батькові</label>
                        <input name="patronymic" value="{{ $patronymic }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
            </section>

            <section class="border border-slate-800 bg-slate-900 p-3">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Особиста інформація</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Паспорт</label>
                        <input name="passport_number" value="{{ old('passport_number', $client->passport_number) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Паспорт видано</label>
                        <input name="passport_issued_by" value="{{ old('passport_issued_by', $client->passport_issued_by) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-slate-500">Зареєстрований (де)</label>
                        <input name="address_registered" value="{{ old('address_registered', $client->address_registered) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-slate-500">Проживає (де)</label>
                        <input name="address_residence" value="{{ old('address_residence', $client->address_residence) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">ІПН</label>
                        <input name="tax_id" value="{{ old('tax_id', $client->tax_id) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Права</label>
                        <input name="driver_license" value="{{ old('driver_license', $client->driver_license) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Дата народження</label>
                        <input name="birth_date" type="date" value="{{ old('birth_date', $client->birth_date?->format('Y-m-d')) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
            </section>

            <section class="border border-slate-800 bg-slate-900 p-3">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Додатково</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Досвід у таксі (років)</label>
                        <input name="taxi_experience_years" type="number" min="0" max="60"
                               value="{{ old('taxi_experience_years', $client->taxi_experience_years) }}"
                               class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs text-slate-500">Знання міста</label>
                        <select name="city_knowledge" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="">—</option>
                            @foreach ($cityKnowledge as $key => $label)
                                <option value="{{ $key }}" @selected(old('city_knowledge', $client->city_knowledge) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs text-slate-500">Нотатки</label>
                        <textarea name="notes" rows="3" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">{{ old('notes', $client->notes) }}</textarea>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-3">
            <section class="border border-slate-800 bg-slate-900 p-3">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Статус</h2>
                <select name="status" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $client->status ?? 'active') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </section>

            <button type="submit" class="w-full bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-500">
                {{ $isCreate ? 'Створити клієнта' : 'Зберегти' }}
            </button>
        </div>
    </div>
</form>
@endsection
