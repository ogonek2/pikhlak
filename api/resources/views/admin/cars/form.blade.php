@extends('admin.layouts.app')
@section('title', $car->exists ? 'Редагувати авто' : 'Нове авто')
@section('content_class', 'p-0')
@section('content')
@php
    $s = $car->specs ?? [];
    $formTab = $formTab ?? request('tab', 'info');
    if (! in_array($formTab, ['info', 'media'], true)) {
        $formTab = 'info';
    }
    $gallery = $car->exists ? $car->media->where('kind', 'gallery')->values() : collect();
    $passports = $car->exists ? $car->media->where('kind', 'tech_passport')->values() : collect();
    $docs = $car->exists ? $car->media->where('kind', 'document')->values() : collect();
@endphp

<div class="border-b border-slate-800 bg-slate-900 px-3 py-2">
    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
        <div>
            <a href="{{ $car->exists ? route('admin.cars.show', [$car, 'tab' => 'files']) : route('admin.cars.index') }}" class="text-xs text-slate-500 hover:text-white">← Назад</a>
            <h1 class="text-lg font-bold">{{ $car->exists ? $car->title() : 'Нове авто' }}</h1>
        </div>
    </div>
    <div class="flex gap-1">
        <a href="{{ $car->exists ? route('admin.cars.edit', [$car, 'tab' => 'info']) : route('admin.cars.create', ['tab' => 'info']) }}"
           class="px-4 py-2 text-sm font-medium {{ $formTab === 'info' ? 'bg-violet-600 text-white' : 'text-slate-400 hover:bg-slate-800' }}">Інформація</a>
        <a href="{{ $car->exists ? route('admin.cars.edit', [$car, 'tab' => 'media']) : route('admin.cars.create', ['tab' => 'media']) }}"
           class="px-4 py-2 text-sm font-medium {{ $formTab === 'media' ? 'bg-violet-600 text-white' : 'text-slate-400 hover:bg-slate-800' }}">Медіа</a>
    </div>
</div>

<form method="POST"
      action="{{ $car->exists ? route('admin.cars.update', $car) : route('admin.cars.store') }}"
      enctype="multipart/form-data"
      class="p-3"
      id="car-form">
    @csrf
    @if ($car->exists) @method('PUT') @endif
    <input type="hidden" name="return_tab" value="{{ $formTab === 'media' ? 'files' : 'information' }}">
    <input type="hidden" name="form_tab" value="{{ $formTab }}">

    {{-- Always keep required fields for media-only save --}}
    @if ($formTab === 'media')
        <input type="hidden" name="make" value="{{ old('make', $car->make) }}">
        <input type="hidden" name="model" value="{{ old('model', $car->model) }}">
        <input type="hidden" name="currency" value="{{ old('currency', $car->currency ?? 'USD') }}">
        <input type="hidden" name="status" value="{{ old('status', $car->status ?? 'draft') }}">
        <input type="hidden" name="fleet_status" value="{{ old('fleet_status', $car->fleet_status ?? 'at_base') }}">
        <input type="hidden" name="year" value="{{ old('year', $car->year) }}">
        <input type="hidden" name="price" value="{{ old('price', $car->price) }}">
        <input type="hidden" name="vin" value="{{ old('vin', $car->vin) }}">
        <input type="hidden" name="description" value="{{ old('description', $car->description) }}">
        <input type="hidden" name="plate_number" value="{{ old('plate_number', $s['plate_number'] ?? '') }}">
        <input type="hidden" name="body_type" value="{{ old('body_type', $s['body_type'] ?? '') }}">
        <input type="hidden" name="color" value="{{ old('color', $s['color'] ?? '') }}">
        <input type="hidden" name="transmission" value="{{ old('transmission', $s['transmission'] ?? '') }}">
        <input type="hidden" name="engine_volume" value="{{ old('engine_volume', $s['engine_volume'] ?? $s['engine'] ?? '') }}">
        <input type="hidden" name="purchase_date" value="{{ old('purchase_date', $s['purchase_date'] ?? '') }}">
        <input type="hidden" name="purchase_price" value="{{ old('purchase_price', $s['purchase_price'] ?? '') }}">
        <input type="hidden" name="purchase_currency" value="{{ old('purchase_currency', $s['purchase_currency'] ?? 'USD') }}">
        <input type="hidden" name="mileage" value="{{ old('mileage', $s['mileage'] ?? '') }}">
        <input type="hidden" name="mileage_unit" value="{{ old('mileage_unit', $s['mileage_unit'] ?? 'km') }}">
        <input type="hidden" name="location" value="{{ old('location', $s['location'] ?? '') }}">
        <input type="hidden" name="tech_passport_number" value="{{ old('tech_passport_number', $s['tech_passport_number'] ?? '') }}">
    @endif

    @if ($formTab === 'info')
        <div class="grid gap-3 xl:grid-cols-3">
            <div class="space-y-3 xl:col-span-2">
                <section class="border border-slate-800 bg-slate-900 p-3">
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Основне</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Марка *</label>
                            <input name="make" value="{{ old('make', $car->make) }}" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Модель *</label>
                            <input name="model" value="{{ old('model', $car->model) }}" required class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Рік</label>
                            <input name="year" type="number" value="{{ old('year', $car->year) }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Гос. номер</label>
                            <input name="plate_number" value="{{ old('plate_number', $s['plate_number'] ?? '') }}" placeholder="KA1081PX" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">VIN</label>
                            <input name="vin" value="{{ old('vin', $car->vin) }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Техпаспорт №</label>
                            <input name="tech_passport_number" value="{{ old('tech_passport_number', $s['tech_passport_number'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Тип кузова</label>
                            <select name="body_type" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                <option value="">—</option>
                                @foreach ($bodyTypes as $key => $label)
                                    <option value="{{ $key }}" @selected(old('body_type', $s['body_type'] ?? '') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Колір</label>
                            <input name="color" value="{{ old('color', $s['color'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">КПП</label>
                            <select name="transmission" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                <option value="">—</option>
                                @foreach ($transmissions as $key => $label)
                                    <option value="{{ $key }}" @selected(old('transmission', $s['transmission'] ?? '') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Обʼєм двигуна</label>
                            <input name="engine_volume" value="{{ old('engine_volume', $s['engine_volume'] ?? $s['engine'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Пробіг</label>
                            <input name="mileage" value="{{ old('mileage', $s['mileage'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Одиниця пробігу</label>
                            <select name="mileage_unit" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach ($mileageUnits as $key => $label)
                                    <option value="{{ $key }}" @selected(old('mileage_unit', $s['mileage_unit'] ?? 'km') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs text-slate-500">Місцезнаходження</label>
                            <input name="location" value="{{ old('location', $s['location'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                    </div>
                </section>

                <section class="border border-slate-800 bg-slate-900 p-3">
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Купівля / ціна</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Дата купівлі</label>
                            <input name="purchase_date" type="date" value="{{ old('purchase_date', $s['purchase_date'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Вартість купівлі</label>
                            <input name="purchase_price" type="number" step="0.01" value="{{ old('purchase_price', $s['purchase_price'] ?? '') }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Валюта купівлі</label>
                            <select name="purchase_currency" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach ($purchaseCurrencies as $key => $label)
                                    <option value="{{ $key }}" @selected(old('purchase_currency', $s['purchase_currency'] ?? 'USD') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Ціна в каталозі</label>
                            <input name="price" type="number" step="0.01" value="{{ old('price', $car->price) }}" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Валюта каталогу</label>
                            <select name="currency" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach ($purchaseCurrencies as $key => $label)
                                    <option value="{{ $key }}" @selected(old('currency', $car->currency ?? 'USD') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <section class="border border-slate-800 bg-slate-900 p-3">
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Опис</h2>
                    <textarea name="description" rows="4" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">{{ old('description', $car->description) }}</textarea>
                </section>
            </div>

            <div class="space-y-3">
                <section class="border border-slate-800 bg-slate-900 p-3">
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">Статуси</h2>
                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Каталог</label>
                            <select name="status" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach ($catalogStatuses as $key => $label)
                                    <option value="{{ $key }}" @selected(old('status', $car->status ?? 'draft') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-slate-500">Флот</label>
                            <select name="fleet_status" class="w-full border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach (config('client_portal.fleet_statuses', []) as $key => $label)
                                    <option value="{{ $key }}" @selected(old('fleet_status', $car->fleet_status ?? 'at_base') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                @if ($aiAvailable)
                <section class="border border-slate-800 bg-slate-900 p-3">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="ai_enrich" value="1" @checked(old('ai_enrich', ! $car->exists)) class="border-slate-600 bg-slate-800">
                        Збагатити через ІІ
                    </label>
                </section>
                @endif

                <button type="submit" class="w-full bg-emerald-600 px-4 py-3 text-sm font-semibold text-white hover:bg-emerald-500">
                    {{ $car->exists ? 'Зберегти' : 'Створити' }}
                </button>

                @if ($car->exists)
                    <a href="{{ route('admin.cars.edit', [$car, 'tab' => 'media']) }}" class="block w-full border border-violet-700 px-4 py-2 text-center text-sm text-violet-300 hover:bg-violet-950">
                        Перейти до медіа →
                    </a>
                @endif
            </div>
        </div>
    @else
        {{-- MEDIA TAB --}}
        @if (! $car->exists)
            <div class="mb-3 border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
                Спочатку збережіть інформацію про авто, потім додавайте медіа.
                <a href="{{ route('admin.cars.create', ['tab' => 'info']) }}" class="underline">До інформації</a>
            </div>
        @else
            <div class="space-y-4">
                <section class="border border-slate-800 bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-800 px-3 py-2">
                        <h2 class="text-sm font-semibold">Фото автомобіля</h2>
                        <span class="text-xs text-slate-500">можна кілька</span>
                    </div>
                    <div class="p-3">
                        <div class="mb-3 grid gap-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5" id="existing-gallery">
                            @foreach ($gallery as $media)
                                <div class="border border-slate-800 bg-slate-950">
                                    <a href="{{ $media->publicUrl() }}" target="_blank" class="block aspect-video overflow-hidden">
                                        <img src="{{ $media->publicUrl() }}" class="h-full w-full object-cover" alt="">
                                    </a>
                                    <label class="flex items-center gap-2 px-2 py-1.5 text-[11px] text-red-400">
                                        <input type="checkbox" name="delete_media[]" value="{{ $media->id }}"> Видалити
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <label class="mb-2 block cursor-pointer border border-dashed border-slate-600 bg-slate-950 px-3 py-6 text-center text-sm text-slate-400 hover:border-violet-500 hover:text-violet-300">
                            <input type="file" name="photos[]" id="photos-input" multiple accept="image/*" class="hidden">
                            + Обрати фото
                        </label>
                        <div id="photos-preview" class="grid gap-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5"></div>
                    </div>
                </section>

                <section class="border border-slate-800 bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-800 px-3 py-2">
                        <h2 class="text-sm font-semibold">Техпаспорт</h2>
                        <span class="text-xs text-slate-500">фото / PDF, кілька файлів</span>
                    </div>
                    <div class="p-3">
                        <div class="mb-3 grid gap-2 sm:grid-cols-3 md:grid-cols-4" id="existing-passports">
                            @foreach ($passports as $media)
                                <div class="border border-slate-800 bg-slate-950">
                                    @if ($media->type === 'image')
                                        <a href="{{ $media->publicUrl() }}" target="_blank" class="block aspect-video overflow-hidden">
                                            <img src="{{ $media->publicUrl() }}" class="h-full w-full object-cover" alt="">
                                        </a>
                                    @else
                                        <a href="{{ $media->publicUrl() }}" target="_blank" class="flex aspect-video items-center justify-center text-xs text-sky-400">PDF / файл</a>
                                    @endif
                                    <label class="flex items-center gap-2 px-2 py-1.5 text-[11px] text-red-400">
                                        <input type="checkbox" name="delete_media[]" value="{{ $media->id }}"> Видалити
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <label class="mb-2 block cursor-pointer border border-dashed border-slate-600 bg-slate-950 px-3 py-6 text-center text-sm text-slate-400 hover:border-violet-500 hover:text-violet-300">
                            <input type="file" name="tech_passports[]" id="passports-input" multiple accept="image/*,application/pdf" class="hidden">
                            + Додати техпаспорт
                        </label>
                        <div id="passports-preview" class="grid gap-2 sm:grid-cols-3 md:grid-cols-4"></div>
                    </div>
                </section>

                <section class="border border-slate-800 bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-800 px-3 py-2">
                        <h2 class="text-sm font-semibold">Документи</h2>
                        <span class="text-xs text-slate-500">договір та інше, кілька файлів</span>
                    </div>
                    <div class="p-3">
                        <div class="mb-3 grid gap-2 sm:grid-cols-3 md:grid-cols-4" id="existing-docs">
                            @foreach ($docs as $media)
                                <div class="border border-slate-800 bg-slate-950">
                                    @if ($media->type === 'image')
                                        <a href="{{ $media->publicUrl() }}" target="_blank" class="block aspect-video overflow-hidden">
                                            <img src="{{ $media->publicUrl() }}" class="h-full w-full object-cover" alt="">
                                        </a>
                                    @else
                                        <a href="{{ $media->publicUrl() }}" target="_blank" class="flex aspect-video flex-col items-center justify-center gap-1 px-2 text-center text-xs text-sky-400">
                                            <span>Файл</span>
                                            <span class="truncate text-slate-500">{{ $media->alt }}</span>
                                        </a>
                                    @endif
                                    <label class="flex items-center gap-2 px-2 py-1.5 text-[11px] text-red-400">
                                        <input type="checkbox" name="delete_media[]" value="{{ $media->id }}"> Видалити
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <label class="mb-2 block cursor-pointer border border-dashed border-slate-600 bg-slate-950 px-3 py-6 text-center text-sm text-slate-400 hover:border-violet-500 hover:text-violet-300">
                            <input type="file" name="documents[]" id="documents-input" multiple class="hidden">
                            + Додати документи
                        </label>
                        <div id="documents-preview" class="grid gap-2 sm:grid-cols-3 md:grid-cols-4"></div>
                    </div>
                </section>

                <button type="submit" class="bg-emerald-600 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-500">
                    Зберегти медіа
                </button>
            </div>
        @endif
    @endif
</form>

@if ($formTab === 'media' && $car->exists)
@push('scripts')
<script>
(function () {
    function bindPreview(inputId, previewId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);
        if (!input || !preview) return;

        input.addEventListener('change', () => {
            preview.innerHTML = '';
            Array.from(input.files || []).forEach((file) => {
                const box = document.createElement('div');
                box.className = 'border border-slate-700 bg-slate-950';
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.className = 'aspect-video w-full object-cover';
                    img.src = URL.createObjectURL(file);
                    box.appendChild(img);
                } else {
                    const label = document.createElement('div');
                    label.className = 'flex aspect-video items-center justify-center px-2 text-center text-xs text-sky-300';
                    label.textContent = file.name;
                    box.appendChild(label);
                }
                const name = document.createElement('div');
                name.className = 'truncate px-2 py-1 text-[10px] text-slate-500';
                name.textContent = file.name;
                box.appendChild(name);
                preview.appendChild(box);
            });
        });
    }

    bindPreview('photos-input', 'photos-preview');
    bindPreview('passports-input', 'passports-preview');
    bindPreview('documents-input', 'documents-preview');
})();
</script>
@endpush
@endif
@endsection
