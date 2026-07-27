@php
    $is = fn (string|array $patterns, ?array $query = null): bool => collect((array) $patterns)->contains(function ($pattern) use ($query) {
        if (! request()->routeIs($pattern)) {
            return false;
        }
        if ($query === null) {
            return true;
        }

        return collect($query)->every(fn ($v, $k) => (string) request()->query($k) === (string) $v);
    });

    $module = match (true) {
        request()->routeIs('admin.client.*') || request()->routeIs('admin.cars.*') => 'crm',
        request()->routeIs('admin.ai.*') || request()->routeIs('admin.faq.*') => 'ai',
        default => 'warming',
    };

    $pendingCalls = 0;
    if (isset($currentProject)) {
        $pendingCalls = \App\Models\ClientManagerRequest::query()
            ->where('project_id', $currentProject->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();
    }

    $tab = function (string $href, string $label, bool $active) {
        $cls = $active
            ? 'border-b-2 border-emerald-400 px-3 py-3 text-sm font-medium text-white'
            : 'border-b-2 border-transparent px-3 py-3 text-sm text-slate-400 hover:text-white';

        return '<a href="'.e($href).'" class="'.$cls.'">'.e($label).'</a>';
    };
@endphp

<header class="sticky top-0 z-40 border-b border-slate-800 bg-slate-900">
    <div class="flex h-12 items-center gap-2 px-3">
        <button type="button" id="sidebar-toggle" class="inline-flex h-8 w-8 items-center justify-center border border-slate-700 text-slate-300 hover:bg-slate-800 lg:hidden" aria-label="Меню">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="square" stroke-width="2" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>

        <a href="{{ route('admin.client.dashboard') }}" class="mr-2 flex shrink-0 items-center gap-1.5">
            <span class="text-base font-bold text-emerald-400">Pikhlak</span>
            <span class="hidden text-[10px] uppercase tracking-wide text-slate-500 sm:inline">CRM</span>
        </a>

        <nav class="hidden items-stretch self-stretch md:flex">
            {!! $tab(route('admin.client.dashboard'), 'CRM', $module === 'crm') !!}
            {!! $tab(route('admin.dashboard'), 'Прогрів', $module === 'warming') !!}
            {!! $tab(route('admin.ai.index'), 'Штучний інтелект', $module === 'ai') !!}
        </nav>

        <div class="ml-auto flex items-center gap-1.5 sm:gap-2">
            {{-- Quick create --}}
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger class="inline-flex h-8 items-center gap-1 bg-violet-700 px-2.5 text-xs font-medium text-white hover:bg-violet-600 sm:px-3 sm:text-sm">
                    <span>+ Створити</span>
                    <svg class="h-3 w-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="square" stroke-width="2" d="M6 9l6 6 6-6"/></svg>
                </button>
                <div data-dropdown-menu class="absolute right-0 top-full z-50 mt-1 hidden w-52 border border-slate-700 bg-slate-900 py-1 shadow-xl">
                    <a href="{{ route('admin.client.clients.create') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Клієнта</a>
                    <a href="{{ route('admin.cars.create') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Автомобіль</a>
                    <div class="my-1 border-t border-slate-800"></div>
                    <a href="{{ route('admin.client.contracts.rent.create') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Договір оренди</a>
                    <a href="{{ route('admin.client.contracts.buyout.create') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Договір викупу</a>
                </div>
            </div>

            {{-- Calls / manager requests bell --}}
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger class="relative inline-flex h-8 w-8 items-center justify-center border border-slate-700 text-slate-300 hover:bg-slate-800 hover:text-white" title="Виклики менеджера">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="square" stroke-width="1.8" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if ($pendingCalls > 0)
                        <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center bg-red-600 px-1 text-[10px] font-bold text-white">{{ $pendingCalls > 99 ? '99+' : $pendingCalls }}</span>
                    @endif
                </button>
                <div data-dropdown-menu class="absolute right-0 top-full z-50 mt-1 hidden w-64 border border-slate-700 bg-slate-900 py-1 shadow-xl">
                    <div class="border-b border-slate-800 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Виклики</div>
                    <a href="{{ route('admin.client.bot.manager-requests') }}" class="block px-3 py-2.5 text-sm text-slate-200 hover:bg-slate-800">
                        Запити менеджера
                        @if ($pendingCalls > 0)
                            <span class="ml-2 bg-red-700 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $pendingCalls }}</span>
                        @else
                            <span class="ml-2 text-xs text-slate-500">немає нових</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.chats.index') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Чати прогріву</a>
                </div>
            </div>

            {{-- User --}}
            <div class="relative" data-dropdown>
                <button type="button" data-dropdown-trigger class="inline-flex h-8 max-w-[140px] items-center gap-1.5 border border-slate-700 px-2 text-xs text-slate-300 hover:bg-slate-800 hover:text-white sm:text-sm">
                    <span class="truncate">{{ auth()->user()->name }}</span>
                    <svg class="h-3 w-3 shrink-0 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="square" stroke-width="2" d="M6 9l6 6 6-6"/></svg>
                </button>
                <div data-dropdown-menu class="absolute right-0 top-full z-50 mt-1 hidden w-56 border border-slate-700 bg-slate-900 py-1 shadow-xl">
                    @isset($currentProject)
                        <div class="border-b border-slate-800 px-3 py-2 text-xs text-slate-500">
                            Проєкт
                            <div class="mt-0.5 truncate font-medium text-slate-300">{{ $currentProject->name }}</div>
                        </div>
                    @endisset
                    <a href="{{ route('admin.client.settings.edit') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Налаштування CRM</a>
                    <a href="{{ route('admin.bot.show') }}" class="block px-3 py-2 text-sm text-slate-300 hover:bg-slate-800 hover:text-white">Бот прогріву</a>
                    <div class="my-1 border-t border-slate-800"></div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="block w-full px-3 py-2 text-left text-sm text-red-400 hover:bg-slate-800">Вийти</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile module tabs --}}
    <nav class="flex items-stretch border-t border-slate-800 md:hidden">
        {!! $tab(route('admin.client.dashboard'), 'CRM', $module === 'crm') !!}
        {!! $tab(route('admin.dashboard'), 'Прогрів', $module === 'warming') !!}
        {!! $tab(route('admin.ai.index'), 'ІІ', $module === 'ai') !!}
    </nav>
</header>
