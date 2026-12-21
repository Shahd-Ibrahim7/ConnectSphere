@props(['type' => 'info', 'title' => null])
@php
$map = [
 'info' => ['border-info/40 bg-info/10 text-info', 'sparkles'],
 'success' => ['border-success/40 bg-success/10 text-success', 'check'],
 'warning' => ['border-warning/40 bg-warning/10 text-warning', 'flag'],
 'error' => ['border-error/40 bg-error/10 text-error', 'x'],
];
[$cls, $ic] = $map[$type] ?? $map['info'];
@endphp
<div role="alert" {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl border p-3.5 text-sm '.$cls]) }}>
    <x-icon :name="$ic" size="w-5 h-5 mt-0.5" />
    <div class="text-ink">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div class="text-soft">{{ $slot }}</div>
    </div>
</div>
