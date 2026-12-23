@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
@php
$icons = ['like' => ['heart', 'bg-error/20 text-error'], 'comment' => ['comment', 'bg-info/20 text-info'], 'friend' => ['user-plus', 'bg-brand/25 text-accent'], 'mention' => ['at', 'bg-warning/20 text-warning'], 'group' => ['users', 'bg-success/20 text-success']];
$kinds = ['reaction' => ['like', 'reacted to your post'], 'comment' => ['comment', 'commented on a post or replied to you'], 'mention' => ['mention', 'mentioned you'], 'friend_request' => ['friend', 'sent you a friend request'], 'friend_accept' => ['friend', 'accepted your friend request'], 'group_invite' => ['group', 'invited you to a group'], 'group_join' => ['group', 'joined your group']];
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="text-2xl font-bold text-ink">Notifications</h1><p class="mt-1 text-soft"><span data-unread-total>{{ $unread }}</span> unread</p></div>
    <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<x-button type="submit" variant="secondary" size="sm" icon="check">Mark all as read</x-button></form>
</div>

<div class="no-scrollbar flex gap-2 overflow-x-auto" data-filter-group="notes" role="tablist">
    @foreach (['all' => 'All', 'unread' => 'Unread', 'mention' => 'Mentions', 'friend' => 'Friend requests'] as $k => $l)
        <button type="button" data-filter="{{ $k }}" data-active="{{ $k === 'all' ? 'true' : 'false' }}" class="shrink-0 rounded-full border border-line bg-card px-4 py-2 text-sm font-medium text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">{{ $l }}</button>
    @endforeach
</div>

<x-card pad="p-2">
    <ul class="divide-y divide-line/60">
        @foreach ($notes as $n)
            @php $nu = \App\Support\Ui::user($n->actor); [$cat, $text] = $kinds[$n->type->value]; [$ic, $tone] = $icons[$cat]; $new = $n->read_at === null; @endphp
            <li data-filter-item="notes" data-note data-category="{{ $cat }}" data-unread="{{ $new ? 'true' : 'false' }}" class="group flex items-center gap-4 rounded-xl px-3 py-3.5 transition hover:bg-elevated data-[unread=true]:bg-brand/10">
                <span class="relative"><x-avatar :user="$nu" size="h-12 w-12" /><span class="absolute -bottom-1 -right-1 grid h-6 w-6 place-items-center rounded-full border-2 border-card {{ $tone }}"><x-icon :name="$ic" size="w-3 h-3" :stroke="2.4" /></span></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[15px] text-soft"><a href="{{ route('profile', $nu['handle']) }}" class="font-semibold text-ink hover:text-accent-light">{{ $nu['name'] }}</a> <button form="open-{{ $n->id }}" class="text-left hover:text-ink">{{ $text }}</button></p>
                    <form id="open-{{ $n->id }}" method="POST" action="{{ route('notifications.open', $n) }}">@csrf</form>
                    <p class="mt-0.5 text-[13px] text-mute">{{ $n->created_at->diffForHumans() }}</p>
                    @if ($n->type->value === 'friend_request' && $new)
                        <div class="mt-2.5 flex gap-2"><x-button size="sm" :href="route('friends')">Review request</x-button></div>
                    @endif
                </div>
                <span data-dot class="h-2.5 w-2.5 shrink-0 rounded-full bg-accent group-data-[unread=false]:hidden"></span>
            </li>
        @endforeach
    </ul>
    <div class="px-3">{{ $notes->links() }}</div>
    <p data-filter-empty="notes" class="hidden p-10 text-center text-soft">You are all caught up. Nothing to show here.</p>
</x-card>
@endsection
