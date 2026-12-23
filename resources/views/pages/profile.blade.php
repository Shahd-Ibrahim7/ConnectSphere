@extends('layouts.app')
@section('title', $profile['name'])

@section('content')
@php
$cover = $profile['cover_url'] ?? asset('images/covers/cover7.svg');
$first = explode(' ', $profile['name'])[0];
@endphp

@if ($errors->any() && $isMe)
    <x-alert type="error" title="Your profile was not saved">{{ $errors->first() }}</x-alert>
@endif

<x-card pad="p-0" class="overflow-hidden">
    <div class="relative h-40 sm:h-56">
        <img src="{{ $cover }}" alt="" class="h-full w-full object-cover">
    </div>
    <div class="px-5 pb-5 sm:px-8">
        <div class="-mt-14 flex flex-wrap items-end gap-4 sm:-mt-16">
            <x-avatar :user="$profile" size="h-28 w-28 sm:h-32 sm:w-32" class="rounded-full ring-4 ring-card" />
            <div class="min-w-0 flex-1 pb-1 pt-16 sm:pt-0">
                <h1 class="truncate text-2xl font-bold text-ink sm:text-3xl">{{ $profile['name'] }}</h1>
                <p class="text-soft">&#64;{{ $profile['handle'] }}@if ($profile['job']) · {{ $profile['job'] }}@endif</p>
            </div>
            <div class="flex gap-2 pb-1">
                @if ($isMe)
                    <x-button variant="primary" icon="pencil" data-modal-open="edit-profile">Edit profile</x-button>
                @else
                    <x-friend-button :user="$profile" :relation="$relation['state']" :friendship-id="$relation['friendship']?->id" size="md" />
@if (($profile['handle'] ?? '') !== auth()->user()->username)
<form method="POST" action="{{ route('users.block', $profile['handle']) }}" onsubmit="return confirm('Block this person?')">@csrf<x-button type="submit" variant="ghost">Block</x-button></form>
<form method="POST" action="{{ route('report', ['user', \App\Models\User::where('username', $profile['handle'])->value('id')]) }}" data-report>@csrf<input type="hidden" name="reason"><button class="text-sm text-mute hover:text-accent">Report</button></form>
@endif
                    <x-button :href="route('messages')" variant="secondary" icon="message">Message</x-button>
                @endif
            </div>
        </div>
        @if ($profile['bio'])<p class="mt-4 max-w-2xl text-[16px] leading-relaxed text-soft">{{ $profile['bio'] }}</p>@endif
        <div class="mt-5 flex flex-wrap gap-x-8 gap-y-2 text-sm text-soft">
            <span><strong class="text-lg font-semibold text-ink">{{ $owner->posts()->whereNull('group_id')->count() }}</strong> posts</span>
            <span><strong class="text-lg font-semibold text-ink">{{ count($friends) }}</strong> friends</span>
            @if (! $isMe)<span><strong class="text-lg font-semibold text-ink">{{ $profile['mutual'] }}</strong> mutual friends</span>@endif
        </div>
    </div>
    <div class="border-t border-line px-3 sm:px-6">
        <div class="no-scrollbar flex gap-1 overflow-x-auto" data-tabs="profile" role="tablist">
            @foreach (['posts' => 'Posts', 'about' => 'About', 'friends' => 'Friends', 'photos' => 'Photos'] as $k => $label)
                <button type="button" role="tab" data-tab="{{ $k }}" data-active="{{ $k === 'posts' ? 'true' : 'false' }}" class="relative shrink-0 px-4 py-4 text-[15px] font-semibold text-soft transition hover:text-ink data-[active=true]:text-ink after:absolute after:inset-x-3 after:bottom-0 after:h-0.5 after:rounded-full after:bg-brand after:opacity-0 data-[active=true]:after:opacity-100">{{ $label }}</button>
            @endforeach
        </div>
    </div>
</x-card>

<div class="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
    <div class="space-y-6">
        <x-card>
            <h2 class="mb-4 text-lg font-semibold text-ink">Intro</h2>
            <ul class="space-y-3.5 text-[15px] text-soft">
                @if ($profile['job'])<li class="flex items-center gap-3"><x-icon name="user" size="w-5 h-5 text-accent" />{{ $profile['job'] }}</li>@endif
                @if ($profile['location'])<li class="flex items-center gap-3"><x-icon name="pin" size="w-5 h-5 text-accent" />Lives in {{ $profile['location'] }}</li>@endif
                <li class="flex items-center gap-3"><x-icon name="calendar" size="w-5 h-5 text-accent" />Joined {{ $joined->format('F Y') }}</li>
                @if ($profile['website'])<li class="flex items-center gap-3"><x-icon name="link" size="w-5 h-5 text-accent" /><a href="{{ $profile['website'] }}" rel="nofollow noopener noreferrer" target="_blank" class="truncate hover:text-accent-light">{{ preg_replace('#^https?://#', '', $profile['website']) }}</a></li>@endif
            </ul>
        </x-card>
        @if (count($friends))
        <x-card>
            <div class="mb-4 flex items-center justify-between"><h2 class="text-lg font-semibold text-ink">Friends</h2><button type="button" data-tab-link="profile:friends" class="text-sm font-medium text-accent hover:text-accent-light">See all</button></div>
            <div class="grid grid-cols-3 gap-2.5">
                @foreach (array_slice($friends, 0, 6) as $f)
                    <a href="{{ route('profile', $f['handle']) }}" class="group block text-center">
                        <img src="{{ $f['avatar_url'] }}" alt="{{ $f['name'] }}" class="aspect-square w-full rounded-xl object-cover transition group-hover:opacity-85">
                        <span class="mt-1 block truncate text-xs text-soft">{{ explode(' ', $f['name'])[0] }}</span>
                    </a>
                @endforeach
            </div>
        </x-card>
        @endif
    </div>

    <div class="min-w-0">
        <section data-tab-panel data-group="profile" data-panel="posts" class="space-y-6">
            @if ($isMe)<x-composer />@endif
            <div data-feed class="space-y-6">
                @forelse ($cards as $card)
                    <x-post-card :post="$card" />
                @empty
                    <x-card class="py-12 text-center"><p class="font-semibold text-ink">No posts yet</p><p class="mt-1 text-soft">When {{ $first }} shares something you can see, it will show up here.</p></x-card>
                @endforelse
            </div>
            <x-pager :paginator="$posts" />
        </section>

        <section data-tab-panel data-group="profile" data-panel="about" class="hidden">
            <x-card>
                <h2 class="text-lg font-semibold text-ink">About {{ $first }}</h2>
                <p class="mt-3 leading-relaxed text-soft">{{ $profile['bio'] ?: 'No bio yet.' }}</p>
                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach ([['Work', $profile['job'] ?: '—'], ['Location', $profile['location'] ?: '—'], ['Username', '@'.$profile['handle']], ['Member since', $joined->format('F Y')]] as [$dt, $dd])
                        <div class="rounded-xl bg-elevated p-4"><dt class="text-xs font-medium text-mute">{{ $dt }}</dt><dd class="mt-1 font-medium text-ink">{{ $dd }}</dd></div>
                    @endforeach
                </dl>
            </x-card>
        </section>

        <section data-tab-panel data-group="profile" data-panel="friends" class="hidden">
            @if (count($friends))
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($friends as $f)
                        <x-card pad="p-4"><x-user-row :user="$f" :sub="$f['job'] ?: '@'.$f['handle']" /></x-card>
                    @endforeach
                </div>
            @else
                <x-card class="py-12 text-center text-soft">No friends to show yet.</x-card>
            @endif
        </section>

        <section data-tab-panel data-group="profile" data-panel="photos" class="hidden">
            @if ($photos->count())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($photos as $p)
                        <a href="{{ route('posts.show', $p) }}" class="group overflow-hidden rounded-2xl border border-line"><img src="{{ asset($p->images->first()->path) }}" alt="" loading="lazy" class="aspect-square w-full object-cover transition duration-500 group-hover:scale-105"></a>
                    @endforeach
                </div>
            @else
                <x-card class="py-12 text-center text-soft">No photos shared yet.</x-card>
            @endif
        </section>
    </div>
</div>

@if ($isMe)
<div id="edit-profile" @if ($errors->any()) data-autoopen @endif class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Edit profile">
    <div data-modal-close class="absolute inset-0"></div>
    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate class="fade-in relative max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-line bg-card p-6 shadow-2xl">
        @csrf @method('PATCH')
        <div class="mb-5 flex items-center justify-between"><h2 class="text-xl font-semibold text-ink">Edit profile</h2><button type="button" data-modal-close class="grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated" aria-label="Close"><x-icon name="x" /></button></div>
        <div class="space-y-4">
            <div class="flex items-center gap-4">
                <x-avatar :user="$profile" size="h-16 w-16" />
                <div class="min-w-0 flex-1 space-y-1.5">
                    <label for="avatar" class="text-sm font-medium text-soft">Profile photo</label>
                    <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" class="block w-full text-sm text-soft file:mr-3 file:rounded-full file:border-0 file:bg-brand file:px-3.5 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-hover">
                    @if ($profile['has_avatar'])<label class="flex cursor-pointer items-center gap-2 text-xs text-soft"><input type="checkbox" name="remove_avatar" value="1" class="h-3.5 w-3.5 rounded border-line bg-elevated accent-[var(--primary)]"> Remove current photo</label>@endif
                    @error('avatar')<p class="text-xs text-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="cover" class="text-sm font-medium text-soft">Cover photo</label>
                <input id="cover" type="file" name="cover" accept="image/jpeg,image/png,image/gif,image/webp" class="block w-full text-sm text-soft file:mr-3 file:rounded-full file:border-0 file:bg-elevated file:px-3.5 file:py-1.5 file:text-sm file:font-semibold file:text-ink hover:file:bg-line">
                @error('cover')<p class="text-xs text-error">{{ $message }}</p>@enderror
            </div>
            <x-input name="name" label="Name" icon="user" :value="old('name', $profile['name'])" :error="$errors->first('name')" required />
            <div class="space-y-1.5"><label for="bio" class="text-sm font-medium text-soft">Bio</label>
                <textarea id="bio" name="bio" rows="3" maxlength="280" class="w-full resize-none rounded-xl border border-line bg-elevated p-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">{{ old('bio', $profile['bio']) }}</textarea>
                @error('bio')<p class="text-xs text-error">{{ $message }}</p>@enderror</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="job_title" label="Work" icon="user" :value="old('job_title', $profile['job'])" :error="$errors->first('job_title')" />
                <x-input name="location" label="Location" icon="pin" :value="old('location', $profile['location'])" :error="$errors->first('location')" />
            </div>
            <x-input name="website" type="url" label="Website" icon="link" placeholder="https://" :value="old('website', $profile['website'])" :error="$errors->first('website')" />
            <x-input name="birth_date" type="date" label="Birthday" :value="old('birth_date', $owner->profile?->birth_date?->format('Y-m-d'))" :error="$errors->first('birth_date')" />
        </div>
        <div class="mt-6 flex justify-end gap-2"><x-button variant="ghost" data-modal-close>Cancel</x-button><x-button type="submit">Save changes</x-button></div>
    </form>
</div>
@endif
@endsection
