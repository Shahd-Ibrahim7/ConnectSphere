@extends('layouts.app')
@section('title', 'Explore')

@section('content')
@php
$postFilters = ['all' => 'All', 'photos' => 'Photos', 'text' => 'Text only', 'friends' => 'From friends'];
$peopleFilters = ['all' => 'Everyone', 'friends' => 'My friends', 'others' => 'Not friends yet'];
$filters = $tab === 'people' ? $peopleFilters : $postFilters;
$base = fn (array $over = []) => route('explore', array_filter(array_merge(['tab' => $tab, 'q' => $q, 'filter' => $filter, 'sort' => $sort, 'tag' => $tag], $over), fn ($v) => $v !== null && $v !== '' && $v !== 'all' && ! ($v === 'latest') && ! ($v === 'posts')));
@endphp
<div>
    <h1 class="text-2xl font-bold text-ink">Explore</h1>
    <p class="mt-1 text-soft">Discover people and posts from across ConnectSphere.</p>
</div>

<form action="{{ route('explore') }}" method="GET" role="search" class="relative">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
    @if ($sort !== 'latest')<input type="hidden" name="sort" value="{{ $sort }}">@endif
    <x-icon name="search" size="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-mute" />
    <input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="{{ $tab === 'people' ? 'Search people by name, username, job or city…' : 'Search posts, authors and #hashtags…' }}" aria-label="Search explore"
           class="h-12 w-full rounded-2xl border border-line bg-card pl-12 pr-28 text-[15px] text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20 [&::-webkit-search-cancel-button]:hidden">
    <button type="submit" class="absolute right-2 top-1/2 h-9 -translate-y-1/2 rounded-full bg-brand px-5 text-sm font-semibold text-white hover:bg-brand-hover">Search</button>
</form>

<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex gap-1.5 rounded-full border border-line bg-card p-1" role="tablist">
        <a href="{{ route('explore', array_filter(['q' => $q])) }}" role="tab" aria-selected="{{ $tab === 'posts' ? 'true' : 'false' }}" data-active="{{ $tab === 'posts' ? 'true' : 'false' }}" class="rounded-full px-5 py-2 text-sm font-semibold text-soft transition data-[active=true]:bg-brand data-[active=true]:text-white">Posts</a>
        <a href="{{ route('explore', array_filter(['tab' => 'people', 'q' => $q])) }}" role="tab" aria-selected="{{ $tab === 'people' ? 'true' : 'false' }}" data-active="{{ $tab === 'people' ? 'true' : 'false' }}" class="rounded-full px-5 py-2 text-sm font-semibold text-soft transition data-[active=true]:bg-brand data-[active=true]:text-white">People</a>
    </div>
    @if ($tab === 'posts')
        <div class="flex items-center gap-2 text-sm text-soft">
            Sort
            <a href="{{ $base(['sort' => 'latest']) }}" data-active="{{ $sort === 'latest' ? 'true' : 'false' }}" class="rounded-full px-3 py-1.5 font-medium hover:text-ink data-[active=true]:bg-brand/15 data-[active=true]:text-accent-light">Latest</a>
            <a href="{{ $base(['sort' => 'popular']) }}" data-active="{{ $sort === 'popular' ? 'true' : 'false' }}" class="rounded-full px-3 py-1.5 font-medium hover:text-ink data-[active=true]:bg-brand/15 data-[active=true]:text-accent-light">Popular</a>
        </div>
    @endif
</div>

<div class="no-scrollbar flex gap-2 overflow-x-auto" aria-label="Filters">
    @foreach ($filters as $key => $label)
        <a href="{{ $base(['filter' => $key]) }}" data-active="{{ $filter === $key ? 'true' : 'false' }}" class="shrink-0 rounded-full border border-line bg-card px-4 py-2 text-sm font-medium text-soft transition hover:border-accent/60 data-[active=true]:border-brand data-[active=true]:bg-brand data-[active=true]:text-white">{{ $label }}</a>
    @endforeach
    @if ($tab === 'posts' && $tag)
        <a href="{{ $base(['tag' => null]) }}" class="flex shrink-0 items-center gap-1.5 rounded-full border border-brand bg-brand/15 px-4 py-2 text-sm font-medium text-accent-light">#{{ $tag }} <x-icon name="x" size="w-3.5 h-3.5" /></a>
    @endif
</div>

@if ($tab === 'posts')
    @if (count($cards))
        <div class="columns-1 gap-4 sm:columns-2 [&>*]:mb-4">
            @foreach ($cards as $card)
                <a href="{{ route('posts.show', $card['id']) }}" class="group block break-inside-avoid overflow-hidden rounded-2xl border border-line bg-card transition hover:-translate-y-0.5 hover:border-accent/50">
                    @if ($card['image_url'])
                        <img src="{{ $card['image_url'] }}" alt="" loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-500 group-hover:scale-[1.03]">
                    @endif
                    <div class="p-4">
                        @if ($card['text'])<p class="line-clamp-3 text-[15px] text-ink">{{ $card['text'] }}</p>@endif
                        <div class="mt-3 flex items-center justify-between text-[13px] text-mute">
                            <span class="flex min-w-0 items-center gap-2"><x-avatar :user="$card['author']" size="h-6 w-6" /><span class="truncate">{{ $card['author']['name'] }}</span></span>
                            <span class="flex items-center gap-1"><x-icon name="heart" size="w-4 h-4" />{{ $card['reactions'] }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <p class="rounded-2xl border border-dashed border-line p-10 text-center text-soft">No posts match your search. Try a different word or filter.</p>
    @endif
@else
    @if (count($people))
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach ($people as $p)
                <x-card pad="p-4">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('profile', $p['handle']) }}"><x-avatar :user="$p" size="h-14 w-14" /></a>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('profile', $p['handle']) }}" class="block truncate font-semibold text-ink hover:text-accent-light">{{ $p['name'] }}</a>
                            <p class="truncate text-[13px] text-soft">{{ $p['job'] ?: '@'.$p['handle'] }}</p>
                            <p class="truncate text-xs text-mute">{{ $p['location'] }}</p>
                        </div>
                    </div>
                    <div class="mt-4"><x-friend-button :user="$p" :relation="$p['relation']" :friendship-id="$p['friendship_id']" full /></div>
                </x-card>
            @endforeach
        </div>
    @else
        <p class="rounded-2xl border border-dashed border-line p-10 text-center text-soft">No people match your search.</p>
    @endif
@endif
<x-pager :paginator="$paginator" />
@endsection

@section('aside')
    <x-right-rail />
@endsection
