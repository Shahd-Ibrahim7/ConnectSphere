@props(['label' => null, 'name', 'type' => 'text', 'icon' => null, 'hint' => null, 'error' => null])
<div class="space-y-1.5">
    @if ($label)<label for="{{ $name }}" class="text-sm font-medium text-soft">{{ $label }}</label>@endif
    <div class="relative">
        @if ($icon)<x-icon :name="$icon" size="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-mute" />@endif
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" data-field="{{ $name }}"
               {{ $attributes->merge(['class' => 'h-12 w-full rounded-xl border border-line bg-elevated text-sm text-ink placeholder:text-mute transition focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20 '.($icon ? 'pl-11 ' : 'px-4 ').($type === 'password' ? 'pr-11' : 'pr-4')]) }}>
        @if ($type === 'password')
            <button type="button" data-toggle-password="{{ $name }}" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1 text-mute hover:text-ink" aria-label="Show password">
                <x-icon name="eye" size="w-[18px] h-[18px]" />
            </button>
        @endif
    </div>
    <p data-error-for="{{ $name }}" class="{{ $error ? '' : 'hidden' }} text-xs text-error">{{ $error }}</p>
    @if ($hint)<p class="text-xs text-mute">{{ $hint }}</p>@endif
</div>
