@php
    $plate = $plate ?? null;
    $formatted = $formatted ?? null;
    if (isset($car)) {
        $formatted = $formatted ?: $car->plateFormatted();
        $plate = $plate ?: $car->plateCompact();
    } elseif ($plate && ! $formatted) {
        $clean = strtoupper(preg_replace('/[^A-ZА-ЯІЇЄҐ0-9]/ui', '', $plate) ?? '');
        $map = ['А' => 'A', 'В' => 'B', 'Е' => 'E', 'І' => 'I', 'К' => 'K', 'М' => 'M', 'Н' => 'H', 'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'Х' => 'X'];
        $clean = strtr($clean, $map);
        $formatted = preg_match('/^([A-Z]{2})(\d{4})([A-Z]{2})$/', $clean, $m)
            ? $m[1].' '.$m[2].' '.$m[3]
            : $clean;
        $plate = str_replace(' ', '', $formatted);
    } elseif ($formatted && ! $plate) {
        $plate = str_replace(' ', '', $formatted);
    }
@endphp
@if ($formatted || $plate)
<span class="inline-flex h-7 items-stretch overflow-hidden border border-black bg-white shadow-sm" title="{{ $plate }}">
    <span class="flex w-5 flex-col items-center justify-center gap-0.5 bg-[#0057b8] py-0.5">
        <span class="flex h-[7px] w-3.5 flex-col overflow-hidden border border-white/40">
            <span class="h-1/2 bg-[#0057b8]"></span>
            <span class="h-1/2 bg-[#ffd700]"></span>
        </span>
        <span class="text-[7px] font-bold leading-none tracking-tight text-white">UA</span>
    </span>
    <span class="flex items-center px-2 font-mono text-[13px] font-bold leading-none tracking-wider text-black">
        {{ $formatted ?: $plate }}
    </span>
</span>
@else
<span class="text-xs text-slate-600">—</span>
@endif
