@extends('layouts.guest')
@section('title', 'Connect. Share. Belong.')

@section('content')
@php
$u = array_fill_keys(['sarah','ali','mona','omar','nour','dina','karim'], ['name' => 'Member', 'handle' => '', 'avatar_url' => asset(\App\Support\Ui::DEFAULT_AVATAR)]);
$features = [
 ['home', 'A feed that feels personal', 'Posts from you and your friends in time order, with live reaction and comment counts.'],
 ['users', 'Friends, not followers', 'Send requests, accept the ones you want and keep your circle close.'],
 ['camera', 'Stories & photos', 'Share a moment in a story or attach photos to any post with instant previews.'],
 ['shield', 'You pick the audience', 'Make every post Public or Friends only. You stay in control of who sees what.'],
 ['message', 'Reactions that say more', 'Like, Love or mark a post Insightful. One reaction per post, easy to change.'],
 ['sparkles', 'Communities', 'Join groups around the things you love and post straight to the group feed.'],
];
@endphp

<div class="bg-hero-glow relative overflow-hidden">
    <header class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 lg:px-8">
        <a href="{{ route('landing') }}"><x-logo size="h-11 w-11" text="text-xl" :tagline="false" /></a>
        <nav class="hidden items-center gap-8 text-[15px] font-medium text-soft md:flex" aria-label="Sections">
            <a href="#features" class="hover:text-ink">Features</a>
            <a href="#communities" class="hover:text-ink">Communities</a>
            <a href="#join" class="hover:text-ink">Join</a>
        </nav>
        <div class="flex items-center gap-2">
            <x-button :href="route('login')" variant="ghost">Log in</x-button>
            <x-button :href="route('register')" class="hidden sm:inline-flex">Create account</x-button>
        </div>
    </header>

    {{-- Hero --}}
    <section class="mx-auto grid max-w-7xl items-center gap-14 px-5 pb-24 pt-10 lg:grid-cols-[1.05fr_1fr] lg:px-8 lg:pt-20">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-line bg-card/70 px-3.5 py-1.5 text-sm text-soft backdrop-blur"><span class="h-2 w-2 rounded-full bg-success"></span>Now open to everyone</span>
            <h1 class="mt-6 text-5xl font-extrabold leading-[1.05] tracking-tight text-ink sm:text-6xl">Connect with the people who matter.</h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-soft">ConnectSphere is a social space for sharing what you are up to, finding your people and belonging to communities that get you. Connect. Share. Belong.</p>
            <div class="mt-9 flex flex-wrap items-center gap-3">
                <x-button :href="route('register')" size="lg" icon="user-plus">Join ConnectSphere</x-button>
                <x-button :href="route('login')" variant="secondary" size="lg">I already have an account</x-button>
            </div>
            <div class="mt-10 flex items-center gap-4">
                <div class="flex -space-x-3">
                    @foreach (['sarah', 'ali', 'mona', 'omar', 'nour'] as $k)<x-avatar :user="$u[$k]" size="h-10 w-10" class="rounded-full ring-2 ring-main" />@endforeach
                </div>
                <p class="text-sm text-soft">Friends are already sharing their golden hours here.</p>
            </div>
        </div>

        {{-- Product preview --}}
        <div class="relative mx-auto w-full max-w-xl">
            <div class="absolute -inset-6 -z-10 rounded-[2rem] bg-brand/25 blur-3xl"></div>
            <x-card pad="p-0" class="overflow-hidden shadow-2xl">
                <div class="flex items-center gap-3 p-5">
                    <x-avatar :user="$u['sarah']" size="h-12 w-12" online />
                    <div><p class="font-semibold text-ink">A member</p><p class="text-[13px] text-mute">2h ago · Public</p></div>
                </div>
                <p class="px-5 pb-3 text-[17px] text-ink">Good vibes only ✨💜</p>
                <img src="{{ asset('images/posts/sunset.svg') }}" alt="Sunset skyline" class="aspect-[16/9] w-full object-cover">
                <div class="flex items-center justify-between px-5 py-4 text-sm text-soft">
                    <span class="flex items-center gap-2"><span class="flex -space-x-1.5"><span class="grid h-6 w-6 place-items-center rounded-full border-2 border-card bg-brand/40 text-[11px]">👍</span><span class="grid h-6 w-6 place-items-center rounded-full border-2 border-card bg-error/30 text-[11px]">❤️</span></span>248</span>
                    <span>42 comments · 18 shares</span>
                </div>
            </x-card>
            <div class="absolute -left-4 top-24 hidden items-center gap-3 rounded-2xl border border-line bg-elevated p-3 pr-5 shadow-2xl sm:flex md:-left-10">
                <x-avatar :user="$u['dina']" size="h-10 w-10" /><div><p class="text-sm font-semibold text-ink">New connection</p><p class="text-xs text-mute">sent you a friend request</p></div>
            </div>
            <div class="absolute -right-3 bottom-16 hidden items-center gap-2 rounded-2xl border border-line bg-elevated px-4 py-3 shadow-2xl sm:flex md:-right-8">
                <x-icon name="flame" size="w-5 h-5 text-orange-400" fill="currentColor" :stroke="1" /><span class="text-sm font-semibold text-accent">#ConnectSphere</span><span class="text-xs text-mute">61K posts</span>
            </div>
        </div>
    </section>
</div>

{{-- Features --}}
<section id="features" class="mx-auto max-w-7xl scroll-mt-8 px-5 py-24 lg:px-8">
    <div class="max-w-2xl">
        <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">Everything you need to stay close</h2>
        <p class="mt-4 text-lg text-soft">Simple tools for sharing, reacting and talking, without the noise.</p>
    </div>
    <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($features as [$ic, $title, $text])
            <x-card pad="p-6" class="transition hover:-translate-y-0.5 hover:border-accent/50">
                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand/15 text-accent"><x-icon :name="$ic" size="w-6 h-6" /></span>
                <h3 class="mt-5 text-lg font-semibold text-ink">{{ $title }}</h3>
                <p class="mt-2 leading-relaxed text-soft">{{ $text }}</p>
            </x-card>
        @endforeach
    </div>
</section>

{{-- Communities --}}
<section id="communities" class="scroll-mt-8 border-y border-line bg-sidebar/60">
    <div class="mx-auto max-w-7xl px-5 py-24 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">Find a group for everything you love</h2>
                <p class="mt-4 text-lg text-soft">From Laravel developers to Cairo photographers, there is a place for your interests.</p>
            </div>
            <x-button :href="route('communities')" variant="secondary">Browse communities</x-button>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (\App\Models\Group::where('privacy', 'public')->withCount('memberships')->orderByDesc('memberships_count')->limit(3)->get() as $g)
                <a href="{{ route('communities.show', $g->slug) }}" class="group overflow-hidden rounded-2xl border border-line bg-card transition hover:border-accent/50">
                    <img src="{{ asset($g->cover_path ?? 'images/covers/cover1.svg') }}" alt="" class="h-32 w-full object-cover transition duration-500 group-hover:scale-105">
                    <div class="p-5"><h3 class="font-semibold text-ink">{{ $g->name }}</h3><p class="mt-1 text-sm text-mute">{{ number_format($g->memberships_count) }} members</p></div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section id="join" class="mx-auto max-w-7xl scroll-mt-8 px-5 py-24 lg:px-8">
    <div class="promo-blob relative overflow-hidden rounded-[2rem] border border-line px-8 py-16 text-center">
        <h2 class="mx-auto max-w-2xl text-3xl font-bold tracking-tight text-ink sm:text-4xl">A bigger community, a closer world.</h2>
        <p class="mx-auto mt-4 max-w-xl text-lg text-soft">Create your free account and find your first ten friends today.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-button :href="route('register')" size="lg">Create account</x-button>
            <x-button :href="route('login')" variant="secondary" size="lg">Log in</x-button>
        </div>
    </div>
</section>

<footer class="border-t border-line">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-mute lg:px-8">
        <x-logo size="h-9 w-9" text="text-base" :tagline="false" />
        <p>© {{ date('Y') }} ConnectSphere. Connect. Share. Belong.</p>
    </div>
</footer>
@endsection
