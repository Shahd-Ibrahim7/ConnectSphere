@extends('layouts.app')
@section('title', $profile['name'])

@section('content')
@php
$users = config('mock.users'); $meKey = config('mock.me');
$isMe = $profile['key'] === $meKey;
$posts = array_values(array_filter(config('mock.posts'), fn ($p) => $p['user'] === $profile['key']));
$friends = array_values(array_diff(config('mock.friends'), [$profile['key']]));
$covers = ['cover7.svg', 'cover1.svg', 'cover2.svg', 'cover4.svg', 'cover3.svg', 'cover5.svg', 'cover6.svg'];
$cover = $isMe ? 'cover7.svg' : $covers[abs(crc32($profile['key'])) % count($covers)];
@endphp

<x-card pad="p-0" class="overflow-hidden">
    <div class="relative h-40 sm:h-56">
        <img src="{{ asset('images/covers/'.$cover) }}" alt="" class="h-full w-full object-cover">
        @if ($isMe)<button type="button" data-toast="Cover photo upload will work once the backend is connected." class="absolute bottom-3 right-3 flex items-center gap-2 rounded-full bg-black/50 px-3.5 py-2 text-sm font-medium text-white backdrop-blur hover:bg-black/70"><x-icon name="camera" size="w-4 h-4" />Edit cover</button>@endif
    </div>
    <div class="px-5 pb-5 sm:px-8">
        <div class="-mt-14 flex flex-wrap items-end gap-4 sm:-mt-16">
            <x-avatar :user="$profile" size="h-28 w-28 sm:h-32 sm:w-32" online class="rounded-full ring-4 ring-card" />
            <div class="min-w-0 flex-1 pb-1 pt-16 sm:pt-0">
                <h1 class="truncate text-2xl font-bold text-ink sm:text-3xl" data-profile-name>{{ $profile['name'] }}</h1>
                <p class="text-soft">&#64;{{ $profile['handle'] }} · {{ $profile['job'] }}</p>
            </div>
            <div class="flex gap-2 pb-1">
                @if ($isMe)
                    <x-button variant="primary" icon="pencil" data-modal-open="edit-profile">Edit profile</x-button>
                @else
                    <button type="button" data-friend-btn class="inline-flex h-10 items-center gap-2 rounded-full bg-brand px-4 text-sm font-semibold text-white transition hover:bg-brand-hover data-[on=true]:bg-elevated data-[on=true]:text-soft"><x-icon name="user-plus" size="w-4 h-4" /><span data-friend-label>Add friend</span></button>
                    <x-button :href="route('messages')" variant="secondary" icon="message">Message</x-button>
                @endif
            </div>
        </div>
        <p class="mt-4 max-w-2xl text-[16px] leading-relaxed text-soft" data-profile-bio>{{ $profile['bio'] }}</p>
        <div class="mt-5 flex flex-wrap gap-x-8 gap-y-2 text-sm text-soft">
            <span><strong class="text-lg font-semibold text-ink">{{ count($posts) }}</strong> posts</span>
            <span><strong class="text-lg font-semibold text-ink">{{ count($friends) + 1 }}</strong> friends</span>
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
                <li class="flex items-center gap-3"><x-icon name="user" size="w-5 h-5 text-accent" />{{ $profile['job'] }}</li>
                <li class="flex items-center gap-3"><x-icon name="pin" size="w-5 h-5 text-accent" />Lives in {{ $profile['location'] }}</li>
                <li class="flex items-center gap-3"><x-icon name="calendar" size="w-5 h-5 text-accent" />Joined March 2025</li>
                <li class="flex items-center gap-3"><x-icon name="globe" size="w-5 h-5 text-accent" />Public profile</li>
            </ul>
        </x-card>
        <x-card>
            <div class="mb-4 flex items-center justify-between"><h2 class="text-lg font-semibold text-ink">Friends</h2><button type="button" data-tab-link="profile:friends" class="text-sm font-medium text-accent hover:text-accent-light">See all</button></div>
            <div class="grid grid-cols-3 gap-2.5">
                @foreach (array_slice($friends, 0, 6) as $fk)
                    <a href="{{ route('profile', $users[$fk]['handle']) }}" class="group block text-center">
                        <img src="{{ asset('images/avatars/'.$users[$fk]['avatar']) }}" alt="{{ $users[$fk]['name'] }}" class="aspect-square w-full rounded-xl object-cover transition group-hover:opacity-85">
                        <span class="mt-1 block truncate text-xs text-soft">{{ explode(' ', $users[$fk]['name'])[0] }}</span>
                    </a>
                @endforeach
            </div>
        </x-card>
    </div>

    <div class="min-w-0">
        <section data-tab-panel data-group="profile" data-panel="posts" class="space-y-6">
            @if ($isMe)<x-composer />@endif
            <div data-feed class="space-y-6">
                @forelse ($posts as $post)
                    <x-post-card :post="$post" />
                @empty
                    <x-card class="py-12 text-center"><p class="font-semibold text-ink">No posts yet</p><p class="mt-1 text-soft">When {{ explode(' ', $profile['name'])[0] }} shares something, it will show up here.</p></x-card>
                @endforelse
            </div>
        </section>

        <section data-tab-panel data-group="profile" data-panel="about" class="hidden">
            <x-card>
                <h2 class="text-lg font-semibold text-ink">About {{ explode(' ', $profile['name'])[0] }}</h2>
                <p class="mt-3 leading-relaxed text-soft" data-profile-bio-about>{{ $profile['bio'] }}</p>
                <dl class="mt-6 grid gap-5 sm:grid-cols-2">
                    @foreach ([['Work', $profile['job']], ['Location', $profile['location']], ['Username', '@'.$profile['handle']], ['Member since', 'March 2025']] as [$dt, $dd])
                        <div class="rounded-xl bg-elevated p-4"><dt class="text-xs font-medium text-mute">{{ $dt }}</dt><dd class="mt-1 font-medium text-ink">{{ $dd }}</dd></div>
                    @endforeach
                </dl>
            </x-card>
        </section>

        <section data-tab-panel data-group="profile" data-panel="friends" class="hidden">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($friends as $fk)
                    <x-card pad="p-4"><x-user-row :user="$users[$fk]" /></x-card>
                @endforeach
            </div>
        </section>

        <section data-tab-panel data-group="profile" data-panel="photos" class="hidden">
            @php $photos = array_values(array_filter($posts, fn ($p) => ! empty($p['image']))); @endphp
            @if ($photos)
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($photos as $p)
                        <a href="{{ route('posts.show', $p['id']) }}" class="group overflow-hidden rounded-2xl border border-line"><img src="{{ asset('images/posts/'.$p['image'].'.svg') }}" alt="" class="aspect-square w-full object-cover transition duration-500 group-hover:scale-105"></a>
                    @endforeach
                </div>
            @else
                <x-card class="py-12 text-center text-soft">No photos shared yet.</x-card>
            @endif
        </section>
    </div>
</div>

@if ($isMe)
<div id="edit-profile" class="fixed inset-0 z-[70] hidden items-center justify-center bg-black/70 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="Edit profile">
    <div data-modal-close class="absolute inset-0"></div>
    <form data-edit-profile class="fade-in relative w-full max-w-md rounded-2xl border border-line bg-card p-6 shadow-2xl">
        <div class="mb-5 flex items-center justify-between"><h2 class="text-xl font-semibold text-ink">Edit profile</h2><button type="button" data-modal-close class="grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated" aria-label="Close"><x-icon name="x" /></button></div>
        <div class="space-y-4">
            <x-input name="edit_name" label="Name" icon="user" :value="$profile['name']" />
            <div class="space-y-1.5"><label for="edit_bio" class="text-sm font-medium text-soft">Bio</label>
                <textarea id="edit_bio" name="edit_bio" rows="4" maxlength="160" class="w-full resize-none rounded-xl border border-line bg-elevated p-4 text-sm text-ink focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">{{ $profile['bio'] }}</textarea></div>
        </div>
        <div class="mt-6 flex justify-end gap-2"><x-button variant="ghost" data-modal-close>Cancel</x-button><x-button type="submit">Save changes</x-button></div>
    </form>
</div>
@endif
@endsection
