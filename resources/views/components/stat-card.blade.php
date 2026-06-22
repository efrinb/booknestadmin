@props(['label', 'value', 'icon', 'color' => 'indigo', 'sub' => null])
@php
    $colors = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'blue'   => 'bg-blue-50 text-blue-600',   // ← add this
        'green'  => 'bg-green-50 text-green-600',
        'amber'  => 'bg-amber-50 text-amber-600',
        'red'    => 'bg-red-50 text-red-600',
    ];
@endphp
<div class="bg-white rounded-xl border border-gray-200 p-5 flex items-start gap-4">
    <div class="rounded-lg p-2.5 {{ $colors[$color] ?? $colors['indigo'] }}">
        {!! $icon !!}
    </div>
    <div>
        <p class="text-2xl font-bold text-gray-800">{{ $value }}</p>
        <p class="text-sm text-gray-500">{{ $label }}</p>
        @if($sub)
            <p class="text-xs text-gray-400 mt-0.5">{{ $sub }}</p>
        @endif
    </div>
</div>
