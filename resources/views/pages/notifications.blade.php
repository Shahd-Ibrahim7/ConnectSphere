@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
@php
$users = config('mock.users');
$icons = ['like' => ['heart', 'bg-error/20 text-error'], 'comment' => ['comment', 'bg-info/20 text-info'], 'friend' => ['user-plus', 'bg-brand/25 text-accent'], 'mention' => ['at', 'bg-warning/20 text-warning'], 'group' => ['users', 'bg-success/20 text-success']];
$unread = count(array_filter(config('mock.notifications'), fn ($n) => $n['unread']));
@endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><h1 class="text-2xl font-bold text-ink">Notifications</h1><p class="mt-1 text-soft"><span data-unread-total>{{ $unread }}</span> unread</p></div>
    <x-button variant="secondary" size="sm" icon="check" data-mark-all>Mark all as read</x-button>
</div>

<div class="no-scrollbar flex gap-2 overflow-x-auto" data-filter-group="notes" role="tablist">
    @foreach (['all' => 'All', 'unread' => 'Unread', 'mention' => 'Mentions', 'friend' => 'Friend requests'] as $k => $l)
        <button type="button" data-filter="{{ $k }}" data-active="{{ $k === 'all' ? 'true' : 'false' }}" class="shrink-0 rounded-full border border-line bg-card px-4 py-2 text-sm font-medium text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">{{ $l }}</button>
    @endforeach
</div>

<x-card pad="p-2">
    <ul class="divide-y divide-line/60">
        @foreach (config('mock.notifications') as $n)
            @php $nu = $users[$n['user']]; [$ic, $tone] = $icons[$n['type']]; @endphp
            <li data-filter-item="notes" data-note data-category="{{ $n['type'] }}" data-unread="{{ $n['unread'] ? 'true' : 'false' }}" class="group flex items-center gap-4 rounded-xl px-3 py-3.5 transition hover:bg-elevated data-[unread=true]:bg-brand/10">
                <span class="relative"><x-avatar :user="$nu" size="h-12 w-12" /><span class="absolute -bottom-1 -right-1 grid h-6 w-6 place-items-center rounded-full border-2 border-card {{ $tone }}"><x-icon :name="$ic" size="w-3 h-3" :stroke="2.4" /></span></span>
                <div class="min-w-0 flex-1">
                    <p class="text-[15px] text-soft"><a href="{{ route('profile', $nu['handle']) }}" class="font-semibold text-ink hover:text-accent-light">{{ $nu['name'] }}</a> {{ $n['text'] }}</p>
                    <p class="mt-0.5 text-[13px] text-mute">{{ $n['time'] }}</p>
                    @if ($n['type'] === 'friend' && $n['unread'])
                        <div class="mt-2.5 flex gap-2"><x-button size="sm" :href="route('friends')">Review request</x-button></div>
                    @endif
                </div>
                <span data-dot class="h-2.5 w-2.5 shrink-0 rounded-full bg-accent group-data-[unread=false]:hidden"></span>
            </li>
        @endforeach
    </ul>
    <p data-filter-empty="notes" class="hidden p-10 text-center text-soft">You are all caught up. Nothing to show here.</p>
</x-card>
@endsection
