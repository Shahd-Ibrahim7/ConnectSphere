@extends('layouts.app')
@section('title', $group->name)

@section('content')
<a href="{{ route('communities') }}" class="inline-flex items-center gap-2 text-sm font-medium text-soft hover:text-ink"><x-icon name="chevron-left" size="w-4 h-4" />All communities</a>
@foreach ($errors->all() as $e)<p class="text-sm text-error">{{ $e }}</p>@endforeach

<x-card pad="p-0" class="overflow-hidden">
    <img src="{{ asset($group->cover_path ?? 'images/covers/cover1.svg') }}" alt="" class="h-40 w-full object-cover sm:h-56">
    <div class="p-5 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ink sm:text-3xl">{{ $group->name }}</h1>
                <p class="mt-1 text-soft">{{ ucfirst($group->getRawOriginal('privacy')) }} group · {{ $group->memberships()->count() }} members</p>
            </div>
            @if ($role)
                <form method="POST" action="{{ route('communities.leave', $group->slug) }}" onsubmit="return confirm('Leave this group? Your posts in it will be permanently deleted.')">@csrf @method('DELETE')<x-button type="submit" variant="secondary">Leave group</x-button></form>
            @elseif ($group->getRawOriginal('privacy') === 'public')
                <form method="POST" action="{{ route('communities.join', $group->slug) }}">@csrf<x-button type="submit">Join group</x-button></form>
            @endif
        </div>
        <div class="no-scrollbar -mx-2 mt-6 flex gap-1 overflow-x-auto border-t border-line pt-2" data-tabs="group" role="tablist">
            @foreach (['feed' => 'Feed', 'about' => 'About', 'members' => 'Members'] as $k => $l)
                <button type="button" role="tab" data-tab="{{ $k }}" data-active="{{ $k === 'feed' ? 'true' : 'false' }}" class="rounded-full px-4 py-2.5 text-[15px] font-semibold text-soft transition hover:text-ink data-[active=true]:bg-brand/15 data-[active=true]:text-accent-light">{{ $l }}</button>
            @endforeach
        </div>
    </div>
</x-card>

<section data-tab-panel data-group="group" data-panel="feed" class="space-y-6">
    @if ($role)
        <x-composer :post-url="route('communities.posts', $group->slug)" />
        @foreach ($posts as $post)<x-post-card :post="\App\Support\Ui::post($post)" />@endforeach
    @else
        <x-card><p class="text-soft">Join this group to see and write posts.</p></x-card>
    @endif
</section>

<section data-tab-panel data-group="group" data-panel="about" class="hidden">
    <x-card>
        <h2 class="text-lg font-semibold text-ink">About this group</h2>
        <p class="mt-3 whitespace-pre-line leading-relaxed text-soft">{{ $group->description }}</p>
        <h3 class="mt-6 font-semibold text-ink">Group rules</h3>
        <ol class="mt-3 list-inside list-decimal space-y-2 text-soft">@foreach ($rules as $r)<li>{{ $r }}</li>@endforeach</ol>
        @can('manage', $group)
            <form method="POST" action="{{ route('communities.update', $group->slug) }}" class="mt-6 space-y-3">@csrf @method('PATCH')
                <h3 class="font-semibold text-ink">Edit group</h3>
<input name="name" required maxlength="100" placeholder="Group name" value="{{ old('name', $group->name) }}" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">
<textarea name="description" required rows="3" placeholder="What is it about?" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">{{ old('description', $group->description) }}</textarea>
<select name="category" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">@foreach (['tech', 'creative', 'lifestyle'] as $o)<option value="{{ $o }}" @selected(old('category', $group->getRawOriginal('category')) === $o)>{{ ucfirst($o) }}</option>@endforeach</select>
<select name="privacy" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">@foreach (['public', 'private'] as $o)<option value="{{ $o }}" @selected(old('privacy', $group->getRawOriginal('privacy')) === $o)>{{ ucfirst($o) }}</option>@endforeach</select>
<textarea name="rules" rows="4" placeholder="Rules, one per line" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none">{{ old('rules', $rules->join("\n")) }}</textarea>
                <x-button type="submit" size="sm">Save changes</x-button>
            </form>
        @endcan
    </x-card>
</section>

<section data-tab-panel data-group="group" data-panel="members" class="hidden space-y-4">
    @can('manage', $group)
        <form method="POST" action="{{ route('communities.members.store', $group->slug) }}" class="flex gap-2">@csrf<input name="username" required placeholder="Username to add" class="w-full rounded-xl border border-line bg-elevated p-3 text-sm text-ink focus:border-accent focus:outline-none"><x-button type="submit" size="sm">Add</x-button></form>
    @endcan
    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($members as $m)
            <x-card pad="p-4">
                <x-user-row :user="\App\Support\Ui::user($m->user)" :sub="'@'.$m->user->username"><x-badge>{{ ucfirst($m->getRawOriginal('role')) }}</x-badge></x-user-row>
                @can('manage', $group)
                    <form method="POST" action="{{ route('communities.members.update', [$group->slug, $m->user_id]) }}" class="mt-3 flex gap-4 text-xs font-semibold text-mute">@csrf @method('PATCH')
                        <button name="role" value="{{ $m->getRawOriginal('role') === 'admin' ? 'member' : 'admin' }}" class="hover:text-accent">{{ $m->getRawOriginal('role') === 'admin' ? 'Make member' : 'Make admin' }}</button>
                        <button name="role" value="remove" onclick="return confirm('Remove this member? Their posts in this group will be permanently deleted.')" class="hover:text-error">Remove</button>
                    </form>
                @endcan
            </x-card>
        @endforeach
    </div>
</section>
@endsection
