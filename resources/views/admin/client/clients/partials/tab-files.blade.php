@php
    $photos = $client->media->where('kind', 'photo')->values();
    $licenses = $client->media->where('kind', 'license')->values();
    $docs = $client->media->where('kind', 'document')->values();
@endphp

<div class="space-y-4">
    @foreach ([
        ['kind' => 'photo', 'input' => 'photos', 'title' => 'Фото клієнта', 'items' => $photos, 'accept' => 'image/*'],
        ['kind' => 'license', 'input' => 'licenses', 'title' => 'Фото водійського посвідчення', 'items' => $licenses, 'accept' => 'image/*,application/pdf'],
        ['kind' => 'document', 'input' => 'documents', 'title' => 'Документи (паспорт, договори тощо)', 'items' => $docs, 'accept' => 'image/*,application/pdf'],
    ] as $section)
        <section class="border border-slate-800 bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 px-4 py-3">
                <h3 class="font-semibold">{{ $section['title'] }}</h3>
                <form method="POST" action="{{ route('admin.client.clients.media.store', $client) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="kind" value="{{ $section['kind'] }}">
                    <label class="cursor-pointer bg-violet-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-violet-600">
                        Завантажити файли
                        <input type="file" name="{{ $section['input'] }}[]" multiple accept="{{ $section['accept'] }}" class="hidden" onchange="this.form.submit()">
                    </label>
                </form>
            </div>
            <div class="grid gap-3 p-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                @forelse ($section['items'] as $media)
                    <div class="border border-slate-800 bg-slate-950">
                        @if ($media->type === 'image')
                            <a href="{{ $media->publicUrl() }}" target="_blank" class="block aspect-video overflow-hidden">
                                <img src="{{ $media->publicUrl() }}" alt="" class="h-full w-full object-cover">
                            </a>
                        @else
                            <a href="{{ $media->publicUrl() }}" target="_blank" class="flex aspect-video items-center justify-center text-xs text-sky-400">PDF / файл</a>
                        @endif
                        <div class="flex items-center justify-between gap-2 px-2 py-1.5 text-[10px] text-slate-500">
                            <a href="{{ $media->publicUrl() }}" target="_blank" class="truncate text-sky-400 hover:underline">{{ $media->alt ?: 'файл' }}</a>
                            <form method="POST" action="{{ route('admin.client.clients.media.destroy', [$client, $media]) }}">
                                @csrf @method('DELETE')
                                <button class="text-red-400 hover:underline">Видалити</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full text-sm text-slate-500">Файлів немає</p>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
