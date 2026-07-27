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

    $item = function (string $href, string $label, bool $active = false) {
        $cls = $active
            ? 'flex items-center gap-2 border-l-2 border-emerald-400 bg-slate-800/90 px-3 py-1.5 text-sm font-medium text-white'
            : 'flex items-center gap-2 border-l-2 border-transparent px-3 py-1.5 text-sm text-slate-400 hover:bg-slate-800/60 hover:text-white';

        return '<a href="'.e($href).'" class="'.$cls.'">'.e($label).'</a>';
    };

    $section = fn (string $title) => '<div class="px-3 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-wider text-slate-600">'.e($title).'</div>';
@endphp

<nav class="flex flex-1 flex-col overflow-y-auto pb-4 text-sm">
    @if ($module === 'crm')
        {!! $section('Огляд') !!}
        {!! $item(route('admin.client.dashboard'), 'Дашборд CRM', $is('admin.client.dashboard')) !!}

        {!! $section('Автопарк') !!}
        {!! $item(route('admin.cars.index'), 'Автомобілі', $is('admin.cars.*')) !!}

        {!! $section('Клієнти') !!}
        {!! $item(route('admin.client.clients.index'), 'Усі клієнти', $is('admin.client.clients.*') && ! request()->query('mode')) !!}

        {!! $section('Договори') !!}
        {!! $item(route('admin.client.contracts.index'), 'Оренда', $is(['admin.client.contracts.index', 'admin.client.contracts.show', 'admin.client.contracts.rent.*']) && ! request()->routeIs('admin.client.contracts.buyout.*')) !!}
        {!! $item(route('admin.client.contracts.buyout.index'), 'Викуп', $is('admin.client.contracts.buyout.*')) !!}

        {!! $section('Клієнтський бот') !!}
        {!! $item(route('admin.client.bot.show'), 'Налаштування', $is('admin.client.bot.show')) !!}
        {!! $item(route('admin.client.bot.manager-requests'), 'Виклики менеджера', $is(['admin.client.bot.manager-requests', 'admin.client.bot.manager-requests.*'])) !!}
        {!! $item(route('admin.client.settings.edit'), 'Курс і рахунок', $is('admin.client.settings.*')) !!}
        {!! $item(route('admin.client.traffic.index'), 'Трафік / канали', $is('admin.client.traffic.*')) !!}

    @elseif ($module === 'warming')
        {!! $section('Огляд') !!}
        {!! $item(route('admin.dashboard'), 'Дашборд прогріву', $is('admin.dashboard')) !!}

        {!! $section('Бот') !!}
        {!! $item(route('admin.bot.show'), 'Налаштування', $is('admin.bot.show')) !!}
        {!! $item(route('admin.bot.messages'), 'Тексти і кнопки', $is('admin.bot.messages')) !!}

        {!! $section('Ліди') !!}
        {!! $item(route('admin.chats.index'), 'Чати', $is('admin.chats.*')) !!}
        {!! $item(route('admin.leads.index'), 'Ліди', $is('admin.leads.*')) !!}
        {!! $item(route('admin.lead-statuses.index'), 'Статуси лідів', $is('admin.lead-statuses.*')) !!}
        {!! $item(route('admin.referrals.index'), 'Реф. посилання', $is('admin.referrals.*')) !!}

    @else
        {!! $section('ІІ') !!}
        {!! $item(route('admin.ai.index'), 'ІІ центр', $is('admin.ai.index')) !!}
        {!! $item(route('admin.ai.models'), 'Моделі', $is('admin.ai.models')) !!}
        {!! $item(route('admin.ai.routes'), 'Маршрути', $is(['admin.ai.routes', 'admin.ai.routes.*'])) !!}
        {!! $item(route('admin.ai.filters'), 'Поведінка', $is('admin.ai.filters')) !!}
        {!! $item(route('admin.faq.index'), 'FAQ', $is('admin.faq.*')) !!}
    @endif
</nav>
