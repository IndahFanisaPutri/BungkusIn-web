@props(['tone' => 'stone'])
@php
    $tones = [
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'amber'   => 'bg-amber-50 text-amber-700 ring-amber-200',
        'red'     => 'bg-red-50 text-red-700 ring-red-200',
        'orange'  => 'bg-orange-50 text-orange-700 ring-orange-200',
        'sky'     => 'bg-sky-50 text-sky-700 ring-sky-200',
        'stone'   => 'bg-stone-100 text-stone-600 ring-stone-200',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset', $tones[$tone] ?? $tones['stone']]) }}>{{ $slot }}</span>
