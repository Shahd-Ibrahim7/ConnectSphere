@extends('layouts.app')
@section('title', 'Explore')

@section('content')
@php
$users = config('mock.users'); $me = config('mock.me');
$people = collect($users)->except($me);
$cats = ['all' => 'All', 'photos' => 'Photos', 'tech' => 'Tech', 'travel' => 'Travel', 'life' => 'Lifestyle'];
@endphp
<div>
    <h1 class="text-2xl font-bold text-ink">Explore</h1>
    <p class="mt-1 text-soft">Discover people and posts from across ConnectSphere.</p>
</div>

<div class="relative">
    <x-icon name="search" size="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-mute" />
    <input type="search" data-live-filter="explore,explore-people" value="{{ request('q') }}" placeholder="Filter posts and people…" aria-label="Filter explore"
           class="h-12 w-full rounded-2xl border border-line bg-card pl-12 pr-4 text-[15px] text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">
</div>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-1.5 rounded-full border border-line bg-card p-1" data-tabs="explore" role="tablist">
        <button type="button" role="tab" data-tab="posts" data-active="true" class="rounded-full px-5 py-2 text-sm font-semibold text-soft transition data-[active=true]:bg-brand data-[active=true]:text-white">Posts</button>
        <button type="button" role="tab" data-tab="people" class="rounded-full px-5 py-2 text-sm font-semibold text-soft transition data-[active=true]:bg-brand data-[active=true]:text-white">People</button>
    </div>
</div>

{{-- Posts --}}
<section data-tab-panel data-group="explore" data-panel="posts" class="space-y-5">
    <div class="no-scrollbar flex gap-2 overflow-x-auto" data-filter-group="explore" aria-label="Categories">
        @foreach ($cats as $key => $label)
            <button type="button" data-filter="{{ $key }}" data-active="{{ $key === 'all' ? 'true' : 'false' }}" class="shrink-0 rounded-full border border-line bg-card px-4 py-2 text-sm font-medium text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">{{ $label }}</button>
        @endforeach
    </div>
    <div class="columns-1 gap-4 sm:columns-2 [&>*]:mb-4">
        @foreach (config('mock.posts') as $post)
            @php $pu = $users[$post['user']]; @endphp
            <a href="{{ route('posts.show', $post['id']) }}" data-filter-item="explore" data-category="{{ $post['category'] }}" data-text="{{ strtolower($pu['name'].' '.$post['text']) }}"
               class="group block break-inside-avoid overflow-hidden rounded-2xl border border-line bg-card transition hover:-translate-y-0.5 hover:border-accent/50">
                @if (! empty($post['image']))
                    <img src="{{ asset('images/posts/'.$post['image'].'.svg') }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-[1.03]">
                @endif
                <div class="p-4">
                    <p class="line-clamp-3 text-[15px] text-ink">{{ $post['text'] }}</p>
                    <div class="mt-3 flex items-center justify-between text-[13px] text-mute">
                        <span class="flex min-w-0 items-center gap-2"><x-avatar :user="$pu" size="h-6 w-6" /><span class="truncate">{{ $pu['name'] }}</span></span>
                        <span class="flex items-center gap-1"><x-icon name="heart" size="w-4 h-4" />{{ $post['reactions'] }}</span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
    <p data-filter-empty="explore" class="hidden rounded-2xl border border-dashed border-line p-10 text-center text-soft">No posts match your search. Try a different word or category.</p>
</section>

{{-- People --}}
<section data-tab-panel data-group="explore" data-panel="people" class="hidden">
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($people as $p)
            <x-card pad="p-4" data-filter-item="explore-people" data-text="{{ strtolower($p['name'].' '.$p['job'].' '.$p['location']) }}">
                <div class="flex items-center gap-3">
                    <a href="{{ route('profile', $p['handle']) }}"><x-avatar :user="$p" size="h-14 w-14" /></a>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('profile', $p['handle']) }}" class="block truncate font-semibold text-ink hover:text-accent-light">{{ $p['name'] }}</a>
                        <p class="truncate text-[13px] text-soft">{{ $p['job'] }}</p>
                        <p class="truncate text-xs text-mute">{{ $p['location'] }}</p>
                    </div>
                    <button type="button" data-follow class="h-9 rounded-full bg-brand px-4 text-sm font-semibold text-white transition hover:bg-brand-hover data-[on=true]:bg-elevated data-[on=true]:text-soft">Follow</button>
                </div>
            </x-card>
        @endforeach
    </div>
</section>
@endsection

@section('aside')
    <x-right-rail />
@endsection
