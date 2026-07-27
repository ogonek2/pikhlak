<!DOCTYPE html>
<html lang="uk" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Pikhlak</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-shell h-full bg-slate-950 text-slate-100 antialiased">
<div class="flex min-h-full">
    {{-- Mobile sidebar backdrop --}}
    <div id="sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-black/60 lg:hidden"></div>

    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-56 -translate-x-full flex-col border-r border-slate-800 bg-slate-900 transition-transform duration-200 lg:static lg:translate-x-0">
        <div class="flex h-12 items-center justify-between border-b border-slate-800 px-4 lg:hidden">
            <span class="text-sm font-bold text-emerald-400">Меню</span>
            <button type="button" id="sidebar-close" class="px-2 py-1 text-slate-400 hover:text-white" aria-label="Закрити">✕</button>
        </div>

        <div class="hidden h-12 items-center gap-2 border-b border-slate-800 px-4 lg:flex">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Навігація</span>
        </div>

        @include('admin.layouts.partials.nav')
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        @include('admin.layouts.partials.topbar')

        <main class="min-w-0 flex-1 @hasSection('content_class') @yield('content_class') @else p-3 @endif">
            @if (session('success'))
                <div class="mb-3 border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-3 border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-3 border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<script>
(function () {
    const sidebar = document.getElementById('admin-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-toggle');
    const closeBtn = document.getElementById('sidebar-close');

    function openSidebar() {
        sidebar?.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
    }
    function closeSidebar() {
        sidebar?.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    }
    openBtn?.addEventListener('click', openSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);

    document.querySelectorAll('[data-dropdown]').forEach((wrap) => {
        const trigger = wrap.querySelector('[data-dropdown-trigger]');
        const menu = wrap.querySelector('[data-dropdown-menu]');
        if (!trigger || !menu) return;

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = !menu.classList.contains('hidden');
            document.querySelectorAll('[data-dropdown-menu]').forEach((m) => m.classList.add('hidden'));
            if (!open) menu.classList.remove('hidden');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((m) => m.classList.add('hidden'));
    });
})();
</script>
@stack('scripts')
</body>
</html>
