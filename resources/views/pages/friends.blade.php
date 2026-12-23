@extends('layouts.app')
@section('title', 'Friends')

@section('content')
@php
$active = session('tab', $tab);
$tabs = ['all' => ['All friends', count($friends)], 'requests' => ['Requests', count($incoming)], 'sent' => ['Sent', count($outgoing)], 'suggestions' => ['Suggestions', count($suggestions)]];
@endphp
<div><h1 class="text-2xl font-bold text-ink">Friends</h1><p class="mt-1 text-soft">Manage your connections and find new people.</p></div>

@if ($errors->any())<x-alert type="error">{{ $errors->first() }}</x-alert>@endif

<div class="no-scrollbar flex gap-2 overflow-x-auto" data-tabs="friends" role="tablist">
    @foreach ($tabs as $k => [$label, $n])
        <button type="button" role="tab" data-tab="{{ $k }}" data-active="{{ $k === $active ? 'true' : 'false' }}" class="group flex shrink-0 items-center gap-2 rounded-full border border-line bg-card px-4 py-2.5 text-sm font-semibold text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">
            {{ $label }}<span data-count="{{ $k }}" class="rounded-full bg-elevated px-2 py-0.5 text-xs text-soft group-data-[active=true]:bg-white/25 group-data-[active=true]:text-white">{{ $n }}</span>
        </button>
    @endforeach
</div>

<section data-tab-panel data-group="friends" data-panel="all" class="{{ $active === 'all' ? '' : 'hidden' }} space-y-4">
    @if (count($friends))
        <div class="relative"><x-icon name="search" size="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-mute" />
            <input type="search" data-live-filter="friends-all" placeholder="Search your friends…" aria-label="Search friends" class="h-12 w-full rounded-2xl border border-line bg-card pl-12 pr-4 text-[15px] text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20"></div>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($friends as $f)
                <x-card pad="p-4" data-filter-item="friends-all" data-text="{{ strtolower($f['name'].' '.$f['job'].' '.$f['handle']) }}">
                    <x-user-row :user="$f" :sub="$f['job'] ?: '@'.$f['handle']">
                        <div class="relative" data-dropdown>
                            <button type="button" data-dropdown-trigger class="grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated" aria-label="Friend options"><x-icon name="dots" /></button>
                            <div data-dropdown-menu class="fade-in absolute right-0 top-full z-20 mt-1 hidden w-48 rounded-xl border border-line bg-elevated p-1.5 shadow-2xl">
                                <a href="{{ route('profile', $f['handle']) }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="user" size="w-4 h-4" />View profile</a>
                                <a href="{{ route('messages') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="message" size="w-4 h-4" />Message</a>
                                <form method="POST" action="{{ route('friendships.destroy', $f['friendship_id']) }}" onsubmit="return confirm('Remove {{ addslashes($f['name']) }} from your friends?')">@csrf @method('DELETE')
                                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-error hover:bg-error/10"><x-icon name="x" size="w-4 h-4" />Unfriend</button>
                                </form>
                            </div>
                        </div>
                    </x-user-row>
                </x-card>
            @endforeach
        </div>
        <p data-filter-empty="friends-all" class="hidden rounded-2xl border border-dashed border-line p-10 text-center text-soft">No friends match that search.</p>
    @else
        <p class="rounded-2xl border border-dashed border-line p-10 text-center text-soft">You have no friends yet. Check the Suggestions tab to find people you may know.</p>
    @endif
</section>

<section data-tab-panel data-group="friends" data-panel="requests" class="{{ $active === 'requests' ? '' : 'hidden' }} space-y-4">
    @forelse ($incoming as $r)
        @if ($loop->first)<div class="grid gap-4 sm:grid-cols-2">@endif
        <x-card pad="p-4">
            <x-user-row :user="$r['user']" />
            <div class="mt-4 grid grid-cols-2 gap-2">
                <form method="POST" action="{{ route('friendships.accept', $r['id']) }}">@csrf<x-button type="submit" size="sm" class="w-full">Confirm</x-button></form>
                <form method="POST" action="{{ route('friendships.decline', $r['id']) }}">@csrf<x-button type="submit" size="sm" variant="secondary" class="w-full">Delete</x-button></form>
            </div>
        </x-card>
        @if ($loop->last)</div>@endif
    @empty
        <p class="rounded-2xl border border-dashed border-line p-10 text-center text-soft">No pending requests. New ones will show up here.</p>
    @endforelse
</section>

<section data-tab-panel data-group="friends" data-panel="sent" class="{{ $active === 'sent' ? '' : 'hidden' }} space-y-4">
    @forelse ($outgoing as $r)
        @if ($loop->first)<div class="grid gap-4 sm:grid-cols-2">@endif
        <x-card pad="p-4">
            <x-user-row :user="$r['user']" sub="Request sent · waiting for response">
                <form method="POST" action="{{ route('friendships.destroy', $r['id']) }}">@csrf @method('DELETE')
                    <button type="submit" class="h-9 rounded-full bg-elevated px-4 text-sm font-semibold text-soft transition hover:bg-error/15 hover:text-error">Cancel</button>
                </form>
            </x-user-row>
        </x-card>
        @if ($loop->last)</div>@endif
    @empty
        <p class="rounded-2xl border border-dashed border-line p-10 text-center text-soft">You have no outgoing requests.</p>
    @endforelse
</section>

<section data-tab-panel data-group="friends" data-panel="suggestions" class="{{ $active === 'suggestions' ? '' : 'hidden' }}">
    @if (count($suggestions))
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($suggestions as $p)
                <x-card pad="p-0" class="overflow-hidden text-center">
                    <a href="{{ route('profile', $p['handle']) }}" class="block"><img src="{{ $p['avatar_url'] }}" alt="{{ $p['name'] }}" class="aspect-square w-full object-cover"></a>
                    <div class="p-4">
                        <a href="{{ route('profile', $p['handle']) }}" class="block truncate font-semibold text-ink hover:text-accent-light">{{ $p['name'] }}</a>
                        <p class="text-[13px] text-mute">{{ $p['mutual'] > 0 ? $p['mutual'].' mutual '.\Illuminate\Support\Str::plural('friend', $p['mutual']) : ($p['job'] ?: 'New on ConnectSphere') }}</p>
                        <div class="mt-3"><x-friend-button :user="$p" relation="none" size="md" full /></div>
                    </div>
                </x-card>
            @endforeach
        </div>
    @else
        <p class="rounded-2xl border border-dashed border-line p-10 text-center text-soft">No suggestions right now.</p>
    @endif
</section>
@endsection

@section('aside')
    <x-right-rail />
@endsection
