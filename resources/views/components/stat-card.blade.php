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
            'accent' => 'from-[#1a3c6e] to-[#3568b0]',
            'iconBg' => 'linear-gradient(135deg, #285491, #3568b0)',
            'valueText' => 'text-gray-800',
            'activeRing' => 'ring-2 ring-spv-blue/35 border-spv-blue bg-blue-50/35',
            'dot' => 'bg-spv-blue',
        ],
        'purple' => [
            'accent' => 'from-purple-600 to-fuchsia-500',
            'iconBg' => 'linear-gradient(135deg, #7c3aed, #a855f7)',
            'valueText' => 'text-purple-700',
            'activeRing' => 'ring-2 ring-purple-400/40 border-purple-500 bg-purple-50/35',
            'dot' => 'bg-purple-600',
        ],
        'emerald' => [
            'accent' => 'from-emerald-600 to-emerald-400',
            'iconBg' => 'linear-gradient(135deg, #059e3d, #63c384)',
            'valueText' => 'text-emerald-700',
            'activeRing' => 'ring-2 ring-emerald-400/40 border-emerald-500 bg-emerald-50/35',
            'dot' => 'bg-emerald-600',
        ],
        'amber' => [
            'accent' => 'from-amber-500 to-orange-400',
            'iconBg' => 'linear-gradient(135deg, #d97706, #f59e0b)',
            'valueText' => 'text-amber-600',
            'activeRing' => 'ring-2 ring-amber-400/40 border-amber-500 bg-amber-50/35',
            'dot' => 'bg-amber-500',
        ],
        'rose' => [
            'accent' => 'from-rose-600 to-rose-400',
            'iconBg' => 'linear-gradient(135deg, #e11d48, #fb7185)',
            'valueText' => 'text-rose-600',
            'activeRing' => 'ring-2 ring-rose-400/40 border-rose-500 bg-rose-50/35',
            'dot' => 'bg-rose-600',
        ],
        'slate' => [
            'accent' => 'from-slate-600 to-slate-400',
            'iconBg' => 'linear-gradient(135deg, #475569, #64748b)',
            'valueText' => 'text-slate-700',
            'activeRing' => 'ring-2 ring-slate-400/40 border-slate-500 bg-slate-50',
            'dot' => 'bg-slate-600',
        ],
        'teal' => [
            'accent' => 'from-[#0d5950] to-[#285491]',
            'iconBg' => 'linear-gradient(135deg, #0d5950, #285491)',
            'valueText' => 'text-teal-800',
            'activeRing' => 'ring-2 ring-teal-400/40 border-teal-600 bg-teal-50/35',
            'dot' => 'bg-teal-700',
        ],
    ];

    $t = $themes[$theme] ?? $themes['blue'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => 'group relative overflow-hidden rounded-2xl border px-3.5 py-3 transition-all duration-200 flex items-center justify-between gap-3 '
            . ($active
                ? $t['activeRing'].' shadow-sm'
                : 'bg-white border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.04)] '.($href ? 'hover:-translate-y-0.5 hover:shadow-md hover:border-gray-200 cursor-pointer' : ''))
    ]) }}>
    <!-- Top Subtle Accent Gradient Bar -->
    <span class="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r {{ $t['accent'] }} {{ $active ? 'opacity-100' : 'opacity-70 group-hover:opacity-100' }} transition-opacity"></span>

    <div class="min-w-0">
        <div class="flex items-center gap-1.5">
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider truncate">{{ $label }}</p>
            @if($active)
                <span class="w-1.5 h-1.5 rounded-full {{ $t['dot'] }} shrink-0"></span>
            @endif
        </div>
        <div class="flex items-baseline gap-1 mt-0.5">
            <p class="text-lg sm:text-xl font-black tabular-nums leading-tight {{ $t['valueText'] }}">{{ $value }}</p>
            @if($suffix)
                <span class="text-[11px] font-semibold text-gray-400 truncate">{{ $suffix }}</span>
            @endif
        </div>
    </div>

    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 text-white shadow-xs group-hover:scale-105 transition-transform"
         style="background: {{ $t['iconBg'] }};">
        <i class="{{ $icon }} text-lg"></i>
    </div>
</{{ $tag }}>
