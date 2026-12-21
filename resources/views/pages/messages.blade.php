@extends('layouts.app')
@section('title', 'Messages')

@section('content')
@php
$users = config('mock.users'); $me = $users[config('mock.me')];
$convos = config('mock.conversations');
$threads = [
 'sarah' => [['them', 'Hey! Loved your moodboard 💜'], ['me', 'Thank you! Your sunset shot gave me the colors.'], ['them', 'Sending the raw files tonight 📷']],
 'dina' => [['them', 'Did you push the Blade components?'], ['me', 'Almost, finishing the post card.']],
 'ali' => [['them', 'Check out this CTF write-up'], ['me', 'Reading it now.']],
 'rana' => [['me', 'Here are the lecture notes.'], ['them', 'Thanks for the notes!']],
 'omar' => [['them', 'Sunset tomorrow at 5?'], ['me', 'Count me in.']],
];
@endphp
<h1 class="text-2xl font-bold text-ink">Messages</h1>
<x-card pad="p-0" class="overflow-hidden">
    <div class="grid min-h-[34rem] md:grid-cols-[320px_minmax(0,1fr)]" data-chat>
        <div class="border-b border-line md:border-b-0 md:border-r" data-tabs="chat">
            <div class="p-4"><div class="relative"><x-icon name="search" size="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-mute" /><input type="search" data-live-filter="chats" placeholder="Search messages" aria-label="Search messages" class="h-11 w-full rounded-full border border-line bg-elevated pl-11 pr-4 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none"></div></div>
            <ul class="max-h-[28rem] overflow-y-auto px-2 pb-3">
                @foreach ($convos as $i => $c)
                    @php $cu = $users[$c['user']]; @endphp
                    <li data-filter-item="chats" data-text="{{ strtolower($cu['name'].' '.$c['last']) }}"><button type="button" data-tab="{{ $c['user'] }}" data-active="{{ $i === 0 ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl p-3 text-left transition hover:bg-elevated data-[active=true]:bg-brand/15">
                        <x-avatar :user="$cu" size="h-12 w-12" online />
                        <span class="min-w-0 flex-1"><span class="flex items-center justify-between"><span class="truncate font-semibold text-ink">{{ $cu['name'] }}</span><span class="text-xs text-mute">{{ $c['time'] }}</span></span><span class="block truncate text-sm text-soft">{{ $c['last'] }}</span></span>
                        @if ($c['unread'])<x-badge>{{ $c['unread'] }}</x-badge>@endif
                    </button></li>
                @endforeach
            </ul>
        </div>
        <div class="flex min-w-0 flex-col">
            @foreach ($convos as $i => $c)
                @php $cu = $users[$c['user']]; @endphp
                <div data-tab-panel data-group="chat" data-panel="{{ $c['user'] }}" class="{{ $i === 0 ? '' : 'hidden' }} h-full"><div class="flex h-full min-h-[34rem] flex-col">
                    <div class="flex items-center gap-3 border-b border-line p-4"><x-avatar :user="$cu" size="h-11 w-11" online /><div class="min-w-0 flex-1"><a href="{{ route('profile', $cu['handle']) }}" class="block truncate font-semibold text-ink hover:text-accent-light">{{ $cu['name'] }}</a><p class="text-xs text-success">Active now</p></div></div>
                    <div data-chat-log class="flex-1 space-y-3 overflow-y-auto p-5">
                        @foreach ($threads[$c['user']] as [$who, $msg])
                            <div class="flex {{ $who === 'me' ? 'justify-end' : 'justify-start' }}"><p class="max-w-[78%] rounded-2xl px-4 py-2.5 text-[15px] {{ $who === 'me' ? 'rounded-br-md bg-brand text-white' : 'rounded-bl-md bg-elevated text-ink' }}">{{ $msg }}</p></div>
                        @endforeach
                    </div>
                    <form data-chat-form class="flex items-center gap-3 border-t border-line p-4">
                        <input type="text" data-chat-input placeholder="Write a message…" autocomplete="off" class="h-11 flex-1 rounded-full border border-line bg-elevated px-5 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">
                        <button type="submit" class="grid h-11 w-11 place-items-center rounded-full bg-brand text-white transition hover:bg-brand-hover" aria-label="Send message"><x-icon name="send" size="w-5 h-5" /></button>
                    </form>
                </div></div>
            @endforeach
        </div>
    </div>
</x-card>
@endsection
