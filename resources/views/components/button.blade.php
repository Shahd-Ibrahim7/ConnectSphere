@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'icon' => null])
@php
$variants = [
 'primary' => 'bg-brand text-white hover:bg-brand-hover shadow-[0_6px_20px_-6px_rgb(104_72_232/.7)]',
 'secondary' => 'bg-elevated text-ink border border-line hover:border-accent/60',
 'soft' => 'bg-brand/15 text-accent-light hover:bg-brand/25',
 'ghost' => 'text-soft hover:bg-elevated hover:text-ink',
 'danger' => 'bg-error/15 text-error hover:bg-error/25',
];
$sizes = ['sm' => 'h-8 px-3 text-[13px]', 'md' => 'h-10 px-4 text-sm', 'lg' => 'h-12 px-6 text-base'];
$classes = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all duration-150 active:scale-[.97] disabled:cursor-not-allowed disabled:opacity-50 '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-icon :name="$icon" size="w-4 h-4" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-icon :name="$icon" size="w-4 h-4" />@endif{{ $slot }}</button>
@endif
