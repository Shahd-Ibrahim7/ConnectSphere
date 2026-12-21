@props(['route', 'icon', 'label', 'badge' => null, 'match' => null])
@php $active = request()->routeIs($match ?? $route); @endphp
<a href="{{ route($route) }}" @if($active) aria-current="page" @endif
   class="group flex items-center gap-4 rounded-full px-5 py-3 text-[17px] font-medium transition-all {{ $active ? 'bg-brand text-white glow' : 'text-soft hover:bg-elevated hover:text-ink' }}">
    <x-icon :name="$icon" size="w-6 h-6" :stroke="$active ? 2 : 1.6" />
    <span class="flex-1">{{ $label }}</span>
    @if ($badge)<span data-badge="{{ $route }}" class="grid h-6 min-w-6 place-items-center rounded-full bg-brand px-1.5 text-xs font-semibold text-white {{ $active ? 'bg-white/25' : '' }}">{{ $badge }}</span>@endif
</a>
