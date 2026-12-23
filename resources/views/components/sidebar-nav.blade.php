<div class="flex h-full flex-col">
    <a href="{{ route('home') }}" class="px-2"><x-logo /></a>
    <nav class="mt-9 space-y-1.5" aria-label="Main">
        <x-nav-link route="home" icon="home" label="Home" />
        <x-nav-link route="explore" icon="compass" label="Explore" />
        @php $nav = app(\App\Support\NavCounts::class); @endphp
        <x-nav-link route="friends" icon="user-plus" label="Friends" :badge="$nav->requests() ?: null" />
        <x-nav-link route="messages" icon="message" label="Messages" :badge="$nav->messages() ?: null" />
        <x-nav-link route="notifications" icon="bell" label="Notifications" :badge="$nav->notifications() ?: null" />
        <x-nav-link route="communities" icon="users" label="Communities" match="communities*" />
        <x-nav-link route="profile" icon="user" label="Profile" />
        <div class="relative" data-dropdown>
            <button type="button" data-dropdown-trigger class="flex w-full items-center gap-4 rounded-full px-5 py-3 text-[17px] font-medium text-soft transition hover:bg-elevated hover:text-ink">
                <x-icon name="dots" size="w-6 h-6" :stroke="2.4" /><span class="flex-1 text-left">More</span>
            </button>
            <div data-dropdown-menu class="fade-in absolute bottom-full left-3 z-30 mb-2 hidden w-56 rounded-xl border border-line bg-elevated p-1.5 shadow-2xl">
                <a href="{{ route('posts.create') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="pencil" size="w-4 h-4" />Create post</a>
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="globe" size="w-4 h-4" />About ConnectSphere</a>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-error hover:bg-error/10"><x-icon name="logout" size="w-4 h-4" />Log out</button>
                </form>
            </div>
        </div>
    </nav>
    <div class="promo-blob relative mt-auto overflow-hidden rounded-3xl border border-line p-6 text-center">
        <p class="relative text-[15px] leading-snug text-soft">A bigger community,<br>a closer world</p>
        <x-icon name="heart" size="relative mx-auto mt-4 h-7 w-7 text-accent" />
    </div>
</div>
