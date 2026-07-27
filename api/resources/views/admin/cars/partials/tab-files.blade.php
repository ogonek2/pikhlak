<div class="space-y-4">
    <div class="border border-slate-800 bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Фото автомобіля</h3>
            <div class="flex items-center gap-3">
                <span class="text-xs text-slate-500">{{ $gallery->count() }} файлів</span>
                <a href="{{ route('admin.cars.edit', [$car, 'tab' => 'media']) }}"
                   class="bg-violet-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-violet-600">Додати</a>
            </div>
        </div>
        <div class="grid gap-3 p-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
            @forelse ($gallery as $media)
                <div class="border border-slate-800 bg-slate-950">
                    <a href="{{ $media->publicUrl() }}" target="_blank" class="block aspect-video overflow-hidden">
                        <img src="{{ $media->publicUrl() }}" alt="" class="h-full w-full object-cover">
                    </a>
                    <div class="flex items-center justify-between px-2 py-1.5 text-[10px] text-slate-500">
                        <span>{{ $media->created_at?->format('d.m.Y H:i') }}</span>
                        <form method="POST" action="{{ route('admin.cars.media.destroy', [$car, $media]) }}">
                            @csrf @method('DELETE')
                            <button class="text-red-400 hover:underline">Видалити</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="col-span-full text-sm text-slate-500">Немає фото.
                    <a href="{{ route('admin.cars.edit', [$car, 'tab' => 'media']) }}" class="text-violet-400 hover:underline">Додати</a>
                </p>
            @endforelse
        </div>
    </div>

    <div class="border border-slate-800 bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 px-4 py-3">
            <h3 class="font-semibold">Документи (техпаспорт, договір тощо)</h3>
            <a href="{{ route('admin.cars.edit', [$car, 'tab' => 'media']) }}"
               class="bg-violet-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-violet-600">Додати</a>
        </div>
        <div class="grid gap-3 p-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
            @forelse ($docs as $doc)
                <div class="border border-slate-800 bg-slate-950">
                    @if ($doc->type === 'image')
                        <a href="{{ $doc->publicUrl() }}" target="_blank" class="block aspect-video overflow-hidden">
                            <img src="{{ $doc->publicUrl() }}" alt="" class="h-full w-full object-cover">
                        </a>
                    @else
                        <a href="{{ $doc->publicUrl() }}" target="_blank" class="flex aspect-video flex-col items-center justify-center gap-1 px-2 text-center text-xs text-sky-400">
                            <span>{{ $doc->kind === 'tech_passport' ? 'Техпаспорт' : 'Документ' }}</span>
                            <span class="truncate text-slate-500">{{ $doc->alt }}</span>
                        </a>
                    @endif
                    <div class="flex items-center justify-between px-2 py-1.5 text-[10px] text-slate-500">
                        <span>{{ $doc->created_at?->format('d.m.Y H:i') }}</span>
                        <form method="POST" action="{{ route('admin.cars.media.destroy', [$car, $doc]) }}">
                            @csrf @method('DELETE')
                            <button class="text-red-400 hover:underline">Видалити</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="col-span-full text-sm text-slate-500">У цьому розділі немає записів.
                    <a href="{{ route('admin.cars.edit', [$car, 'tab' => 'media']) }}" class="text-violet-400 hover:underline">Додати</a>
                </p>
            @endforelse
        </div>
    </div>
</div>
