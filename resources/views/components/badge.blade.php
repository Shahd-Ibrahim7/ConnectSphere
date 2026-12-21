@props(['tone' => 'brand'])
@php
$tones = [
 'brand' => 'bg-brand text-white',
 'soft' => 'bg-brand/15 text-accent-light',
 'success' => 'bg-success/15 text-success',
 'warning' => 'bg-warning/15 text-warning',
 'info' => 'bg-info/15 text-info',
 'error' => 'bg-error/15 text-error',
 'muted' => 'bg-elevated text-soft',
];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex min-w-[1.25rem] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-semibold leading-none '.($tones[$tone] ?? $tones['brand'])]) }}>{{ $slot }}</span>
