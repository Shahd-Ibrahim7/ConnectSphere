@props(['size' => 'h-12 w-12', 'tagline' => true, 'text' => 'text-[1.35rem]'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <img src="{{ asset('images/logo.svg') }}" alt="" class="{{ $size }} rounded-2xl glow">
    <span class="leading-tight">
        <span class="block font-semibold tracking-tight text-ink {{ $text }}">ConnectSphere</span>
        @if ($tagline)
            <span class="block text-[13px] text-soft">Connect. Share. Belong.</span>
        @endif
    </span>
</span>
