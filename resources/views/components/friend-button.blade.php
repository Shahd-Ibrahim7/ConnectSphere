@props(['user', 'relation' => 'none', 'friendshipId' => null, 'size' => 'sm', 'full' => false])
@php
$h = $size === 'md' ? 'h-10 px-4 text-sm' : 'h-9 px-4 text-sm';
$w = $full ? 'w-full' : '';
@endphp
@if ($relation === 'none')
    <form method="POST" action="{{ route('friends.request', $user['handle']) }}" class="{{ $w }}">@csrf
        <button type="submit" class="{{ $h }} {{ $w }} inline-flex items-center justify-center gap-2 rounded-full bg-brand font-semibold text-white transition hover:bg-brand-hover active:scale-[.97]"><x-icon name="user-plus" size="w-4 h-4" />Add friend</button>
    </form>
@elseif ($relation === 'sent')
    <form method="POST" action="{{ route('friendships.destroy', $friendshipId) }}" class="{{ $w }}">@csrf @method('DELETE')
        <button type="submit" class="{{ $h }} {{ $w }} rounded-full border border-line bg-elevated font-semibold text-soft transition hover:border-error/60 hover:text-error" title="Cancel your friend request">Cancel request</button>
    </form>
@elseif ($relation === 'received')
    <div class="flex gap-2 {{ $w }}">
        <form method="POST" action="{{ route('friendships.accept', $friendshipId) }}" class="flex-1">@csrf<button type="submit" class="{{ $h }} w-full rounded-full bg-brand font-semibold text-white transition hover:bg-brand-hover">Accept</button></form>
        <form method="POST" action="{{ route('friendships.decline', $friendshipId) }}" class="flex-1">@csrf<button type="submit" class="{{ $h }} w-full rounded-full border border-line bg-elevated font-semibold text-soft transition hover:text-ink">Decline</button></form>
    </div>
@else
    <span class="{{ $h }} {{ $w }} inline-flex items-center justify-center gap-2 rounded-full bg-success/15 font-semibold text-success"><x-icon name="check" size="w-4 h-4" :stroke="2.4" />Friends</span>
@endif
