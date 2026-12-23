@props(['user', 'size' => 'h-10 w-10', 'online' => false, 'ring' => false])
@php $src = $user['avatar_url'] ?? asset('images/avatars/'.$user['avatar']); @endphp
<span {{ $attributes->merge(['class' => 'relative inline-block shrink-0 '.$size]) }}>
    <img src="{{ $src }}" alt="{{ $user['name'] }}" loading="lazy"
         class="h-full w-full rounded-full object-cover {{ $ring ? 'ring-2 ring-accent ring-offset-2 ring-offset-card' : '' }}">
    @if ($online)
        <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full border-2 border-card bg-success"></span>
    @endif
</span>
