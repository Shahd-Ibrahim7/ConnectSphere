@props(['user', 'sub' => null, 'size' => 'h-12 w-12'])
@php $subtitle = $sub ?? (($user['mutual'] ?? 0) > 0 ? $user['mutual'].' mutual friends' : ($user['job'] ?? '')); @endphp
<div {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}>
    <a href="{{ route('profile', $user['handle']) }}"><x-avatar :user="$user" :size="$size" /></a>
    <div class="min-w-0 flex-1">
        <a href="{{ route('profile', $user['handle']) }}" class="block truncate font-semibold text-ink hover:text-accent-light">{{ $user['name'] }}</a>
        <p class="truncate text-[13px] text-soft">{{ $subtitle }}</p>
    </div>
    {{ $slot }}
</div>
