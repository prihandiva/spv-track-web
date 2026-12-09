@props([
    'label',
    'value',
    'icon' => 'ph-fill ph-chart-bar',
    'theme' => 'blue', // blue | purple | emerald | amber | rose | slate | teal | indigo | sky
    'href' => null,
    'active' => false,
    'suffix' => null,
])

@php
    $themes = [
        'blue' => [
            'iconClass' => 'bg-blue-50 text-spv-blue border-blue-100',
            'valueText' => 'text-gray-900',
            'activeRing' => 'ring-2 ring-spv-blue/20 border-spv-blue bg-blue-50/25',
            'hoverBorder' => 'hover:border-blue-200',
            'dot' => 'bg-spv-blue',
        ],
        'purple' => [
            'iconClass' => 'bg-purple-50 text-purple-600 border-purple-100',
            'valueText' => 'text-purple-700',
            'activeRing' => 'ring-2 ring-purple-500/20 border-purple-500 bg-purple-50/25',
            'hoverBorder' => 'hover:border-purple-200',
            'dot' => 'bg-purple-600',
        ],
        'emerald' => [
            'iconClass' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
            'valueText' => 'text-emerald-700',
            'activeRing' => 'ring-2 ring-emerald-500/20 border-emerald-500 bg-emerald-50/25',
            'hoverBorder' => 'hover:border-emerald-200',
            'dot' => 'bg-emerald-600',
        ],
        'amber' => [
            'iconClass' => 'bg-amber-50 text-amber-600 border-amber-100',
            'valueText' => 'text-amber-600',
            'activeRing' => 'ring-2 ring-amber-500/20 border-amber-500 bg-amber-50/25',
            'hoverBorder' => 'hover:border-amber-200',
            'dot' => 'bg-amber-500',
        ],
        'rose' => [
            'iconClass' => 'bg-rose-50 text-rose-600 border-rose-100',
            'valueText' => 'text-rose-600',
            'activeRing' => 'ring-2 ring-rose-500/20 border-rose-500 bg-rose-50/25',
            'hoverBorder' => 'hover:border-rose-200',
            'dot' => 'bg-rose-600',
        ],
        'slate' => [
            'iconClass' => 'bg-slate-100 text-slate-600 border-slate-200',
            'valueText' => 'text-slate-700',
            'activeRing' => 'ring-2 ring-slate-500/20 border-slate-500 bg-slate-50',
            'hoverBorder' => 'hover:border-slate-300',
            'dot' => 'bg-slate-600',
        ],
        'teal' => [
            'iconClass' => 'bg-teal-50 text-teal-700 border-teal-100',
            'valueText' => 'text-teal-800',
            'activeRing' => 'ring-2 ring-teal-500/20 border-teal-600 bg-teal-50/25',
            'hoverBorder' => 'hover:border-teal-200',
            'dot' => 'bg-teal-700',
        ],
    ];

    $t = $themes[$theme] ?? $themes['blue'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => 'group relative overflow-hidden rounded-2xl border p-4 transition-all duration-200 flex items-center justify-between gap-3 '
            . ($active
                ? $t['activeRing'].' shadow-sm'
                : 'bg-white border-gray-100 shadow-[0_2px_10px_rgba(15,23,42,0.04)] '.($href ? 'hover:-translate-y-0.5 hover:shadow-md '.$t['hoverBorder'].' cursor-pointer' : ''))
    ]) }}>
    <div class="min-w-0">
        <div class="flex items-center gap-1.5">
            <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">{{ $label }}</p>
            @if($active)
                <span class="w-1.5 h-1.5 rounded-full {{ $t['dot'] }} shrink-0"></span>
            @endif
        </div>
        <div class="flex items-baseline gap-1.5 mt-1">
            <p class="text-2xl font-black font-mono tabular-nums leading-none {{ $t['valueText'] }}">{{ $value }}</p>
            @if($suffix)
                <span class="text-[11px] font-semibold text-gray-400 truncate">{{ $suffix }}</span>
            @endif
        </div>
    </div>

    <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform {{ $t['iconClass'] }}">
        <i class="{{ $icon }} text-xl"></i>
    </div>
</{{ $tag }}>
