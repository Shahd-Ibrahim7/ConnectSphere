@extends('layouts.app')
@section('title', 'Friends')

@section('content')
@php
$users = config('mock.users');
$tabs = ['all' => ['All friends', count(config('mock.friends'))], 'requests' => ['Requests', count(config('mock.incoming'))], 'sent' => ['Sent', count(config('mock.outgoing'))], 'suggestions' => ['Suggestions', count(config('mock.people_you_may_know'))]];
@endphp
<div><h1 class="text-2xl font-bold text-ink">Friends</h1><p class="mt-1 text-soft">Manage your connections and find new people.</p></div>

<div class="no-scrollbar flex gap-2 overflow-x-auto" data-tabs="friends" role="tablist">
    @foreach ($tabs as $k => [$label, $n])
        <button type="button" role="tab" data-tab="{{ $k }}" data-active="{{ $k === 'all' ? 'true' : 'false' }}" class="group flex shrink-0 items-center gap-2 rounded-full border border-line bg-card px-4 py-2.5 text-sm font-semibold text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">
            {{ $label }}<span data-count="{{ $k }}" class="rounded-full bg-elevated px-2 py-0.5 text-xs text-soft group-data-[active=true]:bg-white/25">{{ $n }}</span>
        </button>
    @endforeach
</div>

<section data-tab-panel data-group="friends" data-panel="all" class="space-y-4">
    <div class="relative"><x-icon name="search" size="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-mute" />
        <input type="search" data-live-filter="friends-all" placeholder="Search your friends…" aria-label="Search friends" class="h-12 w-full rounded-2xl border border-line bg-card pl-12 pr-4 text-[15px] text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20"></div>
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach (config('mock.friends') as $k)
            <x-card pad="p-4" data-filter-item="friends-all" data-text="{{ strtolower($users[$k]['name'].' '.$users[$k]['job']) }}">
                <x-user-row :user="$users[$k]" :sub="$users[$k]['job']">
                    <div class="relative" data-dropdown>
                        <button type="button" data-dropdown-trigger class="grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated" aria-label="Friend options"><x-icon name="dots" /></button>
                        <div data-dropdown-menu class="fade-in absolute right-0 top-full z-20 mt-1 hidden w-48 rounded-xl border border-line bg-elevated p-1.5 shadow-2xl">
                            <a href="{{ route('messages') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="message" size="w-4 h-4" />Message</a>
                            <button type="button" data-unfriend class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-error hover:bg-error/10"><x-icon name="x" size="w-4 h-4" />Unfriend</button>
                        </div>
                    </div>
                </x-user-row>
            </x-card>
        @endforeach
    </div>
    <p data-filter-empty="friends-all" class="hidden rounded-2xl border border-dashed border-line p-10 text-center text-soft">No friends match that search.</p>
</section>

<section data-tab-panel data-group="friends" data-panel="requests" class="hidden space-y-4">
    <div data-list="requests" class="grid gap-4 sm:grid-cols-2">
        @foreach (config('mock.incoming') as $k)
            <x-card pad="p-4" data-request-row="requests">
                <x-user-row :user="$users[$k]" />
                <div class="mt-4 grid grid-cols-2 gap-2" data-request-actions>
                    <x-button size="sm" data-request-action="accept">Confirm</x-button>
                    <x-button size="sm" variant="secondary" data-request-action="decline">Delete</x-button>
                </div>
                <p data-request-result class="mt-4 hidden text-center text-sm text-soft"></p>
            </x-card>
        @endforeach
    </div>
    <p data-empty="requests" class="hidden rounded-2xl border border-dashed border-line p-10 text-center text-soft">No pending requests. New ones will show up here.</p>
</section>

<section data-tab-panel data-group="friends" data-panel="sent" class="hidden space-y-4">
    <div data-list="sent" class="grid gap-4 sm:grid-cols-2">
        @foreach (config('mock.outgoing') as $k)
            <x-card pad="p-4" data-request-row="sent">
                <x-user-row :user="$users[$k]" sub="Request sent · waiting for response">
                    <button type="button" data-request-action="cancel" class="h-9 rounded-full bg-elevated px-4 text-sm font-semibold text-soft transition hover:bg-error/15 hover:text-error">Cancel</button>
                </x-user-row>
            </x-card>
        @endforeach
    </div>
    <p data-empty="sent" class="hidden rounded-2xl border border-dashed border-line p-10 text-center text-soft">You have no outgoing requests.</p>
</section>

<section data-tab-panel data-group="friends" data-panel="suggestions" class="hidden">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach (config('mock.people_you_may_know') as $k)
            @php $p = $users[$k]; @endphp
            <x-card pad="p-0" class="overflow-hidden text-center">
                <a href="{{ route('profile', $p['handle']) }}" class="block"><img src="{{ asset('images/avatars/'.$p['avatar']) }}" alt="{{ $p['name'] }}" class="aspect-square w-full object-cover"></a>
                <div class="p-4">
                    <a href="{{ route('profile', $p['handle']) }}" class="block truncate font-semibold text-ink hover:text-accent-light">{{ $p['name'] }}</a>
                    <p class="text-[13px] text-mute">{{ $p['mutual'] }} mutual friends</p>
                    <button type="button" data-add-friend class="mt-3 h-10 w-full rounded-full bg-brand text-sm font-semibold text-white transition hover:bg-brand-hover data-[on=true]:bg-elevated data-[on=true]:text-soft">Add friend</button>
                </div>
            </x-card>
        @endforeach
    </div>
</section>
@endsection

@section('aside')
    <x-right-rail />
@endsection
