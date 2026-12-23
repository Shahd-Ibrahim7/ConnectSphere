@extends('layouts.app')
@section('title', 'Messages')

@section('content')
@php
$label = fn ($c) => $c->title ?? $c->users->firstWhere('id', '!=', $me->id)?->name ?? 'Deleted user';
$face = fn ($c) => \App\Support\Ui::user($c->users->firstWhere('id', '!=', $me->id) ?? $me);
@endphp
<h1 class="text-2xl font-bold text-ink">Messages</h1>
<x-card pad="p-0" class="overflow-hidden">
    <div class="grid min-h-[34rem] md:grid-cols-[320px_minmax(0,1fr)]" data-chat>
        <div class="border-b border-line md:border-b-0 md:border-r">
            <div class="p-4"><div class="relative"><x-icon name="search" size="pointer-events-none absolute left-3.5 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-mute" /><input type="search" data-live-filter="chats" placeholder="Search messages" aria-label="Search messages" class="h-11 w-full rounded-full border border-line bg-elevated pl-11 pr-4 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none"></div></div>
            <form method="POST" action="{{ route('messages.store') }}" class="space-y-2 px-4 pb-3">@csrf
                <input name="usernames" value="{{ old('usernames') }}" required placeholder="Friend username(s), comma separated" class="h-11 w-full rounded-full border border-line bg-elevated px-5 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">
                <input name="title" value="{{ old('title') }}" maxlength="100" placeholder="Group name (groups only)" class="h-11 w-full rounded-full border border-line bg-elevated px-5 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">
                <x-button type="submit" size="sm">Start chat</x-button>
                @foreach ($errors->all() as $e)<p class="text-sm text-error">{{ $e }}</p>@endforeach
            </form>
            <ul class="max-h-[28rem] overflow-y-auto px-2 pb-3">
                @foreach ($chats as $c)
                    <li data-filter-item="chats" data-text="{{ strtolower($label($c).' '.$c->latestMessage?->body) }}"><a href="{{ route('messages', $c) }}" data-active="{{ $active?->is($c) ? 'true' : 'false' }}" class="flex w-full items-center gap-3 rounded-xl p-3 text-left transition hover:bg-elevated data-[active=true]:bg-brand/15">
                        <x-avatar :user="$face($c)" size="h-12 w-12" />
                        <span class="min-w-0 flex-1"><span class="flex items-center justify-between"><span class="truncate font-semibold text-ink">{{ $label($c) }}</span><span class="text-xs text-mute">{{ $c->latestMessage?->created_at->diffForHumans(short: true) }}</span></span><span class="block truncate text-sm text-soft">{{ $c->latestMessage?->body }}</span></span>
                        @if ($c->unread)<x-badge>{{ $c->unread }}</x-badge>@endif
                    </a></li>
                @endforeach
            </ul>
        </div>
        <div class="flex min-w-0 flex-col">
            @if ($active)
                <div class="flex h-full min-h-[34rem] flex-col">
                    <div class="border-b border-line p-4"><p class="truncate font-semibold text-ink">{{ $label($active) }}</p><p class="text-xs text-mute">{{ $active->users->pluck('name')->join(', ') }}</p></div>
                    <div data-chat-log class="max-h-[28rem] flex-1 space-y-3 overflow-y-auto p-5">
                        @foreach ($log as $m)
                            @php $own = $m->sender_id === $me->id; @endphp
                            <div class="flex {{ $own ? 'justify-end' : 'justify-start' }}"><p class="max-w-[78%] whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-[15px] {{ $own ? 'rounded-br-md bg-brand text-white' : 'rounded-bl-md bg-elevated text-ink' }}">@if (! $own && $active->title)<span class="block text-xs text-mute">{{ $m->sender?->name ?? 'Deleted user' }}</span>@endif{{ $m->body }}</p></div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('messages.send', $active) }}" class="flex items-center gap-3 border-t border-line p-4">@csrf
                        <input type="text" name="body" required maxlength="5000" placeholder="Write a message…" autocomplete="off" class="h-11 flex-1 rounded-full border border-line bg-elevated px-5 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">
                        <button type="submit" class="grid h-11 w-11 place-items-center rounded-full bg-brand text-white transition hover:bg-brand-hover" aria-label="Send message"><x-icon name="send" size="w-5 h-5" /></button>
                    </form>
                </div>
            @else
                <p class="m-auto p-10 text-center text-soft">Choose a conversation or start a new one.</p>
            @endif
        </div>
    </div>
</x-card>
@endsection
