@extends('layouts.app')
@section('title', $group['name'])

@section('content')
@php
$users = config('mock.users');
$allPosts = config('mock.posts');
$idx = array_search($group['slug'], array_column(config('mock.groups'), 'slug'));
$groupPosts = array_map(fn ($p) => array_merge($p, ['group' => ['slug' => $group['slug'], 'name' => $group['name']], 'privacy' => 'public']), array_slice($allPosts, $idx, 3));
$memberKeys = array_slice(array_keys($users), 1, 12);
@endphp
<a href="{{ route('communities') }}" class="inline-flex items-center gap-2 text-sm font-medium text-soft hover:text-ink"><x-icon name="chevron-left" size="w-4 h-4" />All communities</a>

<x-card pad="p-0" class="overflow-hidden">
    <img src="{{ asset('images/covers/'.$group['cover']) }}" alt="" class="h-40 w-full object-cover sm:h-56">
    <div class="p-5 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $group['name'] }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-x-3 text-soft"><span class="flex items-center gap-1.5"><x-icon name="globe" size="w-4 h-4" />Public group</span><span><span data-member-count data-base="{{ $group['members'] - ($group['joined'] ? 1 : 0) }}">{{ number_format($group['members']) }}</span> members</span></p>
            </div>
            <div class="flex items-center gap-3">
                <div class="hidden -space-x-2.5 sm:flex">@foreach (array_slice($memberKeys, 0, 5) as $mk)<x-avatar :user="$users[$mk]" size="h-9 w-9" class="rounded-full ring-2 ring-card" />@endforeach</div>
                <button type="button" data-join data-on="{{ $group['joined'] ? 'true' : 'false' }}" data-member-target class="h-11 rounded-full bg-brand px-6 text-sm font-semibold text-white transition hover:bg-brand-hover data-[on=true]:border data-[on=true]:border-line data-[on=true]:bg-elevated data-[on=true]:text-soft">{{ $group['joined'] ? 'Joined' : 'Join group' }}</button>
            </div>
        </div>
        <div class="no-scrollbar -mx-2 mt-6 flex gap-1 overflow-x-auto border-t border-line pt-2" data-tabs="group" role="tablist">
            @foreach (['feed' => 'Feed', 'about' => 'About', 'members' => 'Members'] as $k => $l)
                <button type="button" role="tab" data-tab="{{ $k }}" data-active="{{ $k === 'feed' ? 'true' : 'false' }}" class="rounded-full px-4 py-2.5 text-[15px] font-semibold text-soft transition hover:text-ink data-[active=true]:bg-brand/15 data-[active=true]:text-accent-light">{{ $l }}</button>
            @endforeach
        </div>
    </div>
</x-card>

<section data-tab-panel data-group="group" data-panel="feed" class="space-y-6">
    <x-composer />
    <div data-feed class="space-y-6">@foreach ($groupPosts as $post)<x-post-card :post="$post" />@endforeach</div>
</section>

<section data-tab-panel data-group="group" data-panel="about" class="hidden">
    <x-card>
        <h2 class="text-lg font-semibold text-ink">About this group</h2>
        <p class="mt-3 leading-relaxed text-soft">{{ $group['about'] }}</p>
        <h3 class="mt-6 font-semibold text-ink">Group rules</h3>
        <ol class="mt-3 space-y-2.5">
            @foreach ($group['rules'] as $i => $r)<li class="flex gap-3 text-soft"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand/20 text-xs font-semibold text-accent">{{ $i + 1 }}</span>{{ $r }}</li>@endforeach
        </ol>
    </x-card>
</section>

<section data-tab-panel data-group="group" data-panel="members" class="hidden">
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($memberKeys as $i => $mk)
            <x-card pad="p-4"><x-user-row :user="$users[$mk]" :sub="$users[$mk]['job']"><x-badge :tone="$i < 2 ? 'soft' : 'muted'">{{ $i < 2 ? 'Admin' : 'Member' }}</x-badge></x-user-row></x-card>
        @endforeach
    </div>
</section>
@endsection

@section('aside')
    <x-card>
        <h2 class="text-lg font-semibold text-ink">Admins</h2>
        <div class="mt-4 space-y-4">@foreach (['ali', 'dina'] as $ak)<x-user-row :user="$users[$ak]" :sub="$users[$ak]['job']" />@endforeach</div>
    </x-card>
    <x-card class="mt-6">
        <h2 class="text-lg font-semibold text-ink">Group rules</h2>
        <ul class="mt-3 space-y-2 text-sm text-soft">@foreach ($group['rules'] as $r)<li class="flex gap-2"><x-icon name="check" size="mt-0.5 w-4 h-4 text-success" />{{ $r }}</li>@endforeach</ul>
    </x-card>
@endsection
