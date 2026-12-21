@php
$users = config('mock.users'); $me = $users[config('mock.me')];
$people = array_slice($users, 1, 8);
@endphp
<header class="sticky top-0 z-20 -mx-4 flex items-center gap-3 bg-main/85 px-4 py-4 backdrop-blur-xl lg:-mx-8 lg:px-8">
    <button type="button" data-drawer-open class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-line bg-card text-soft hover:text-ink lg:hidden" aria-label="Open menu"><x-icon name="menu" /></button>
    <a href="{{ route('home') }}" class="shrink-0 lg:hidden"><img src="{{ asset('images/logo.svg') }}" alt="ConnectSphere" class="h-10 w-10 rounded-xl"></a>

    <div class="relative min-w-0 flex-1" data-search-wrap>
        <form action="{{ route('explore') }}" method="GET" role="search">
            <x-icon name="search" size="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-soft" />
            <input type="search" name="q" data-search value="{{ request('q') }}" autocomplete="off" placeholder="Search on ConnectSphere…" aria-label="Search"
                   class="h-12 w-full rounded-full border border-line bg-card pl-12 pr-14 text-[15px] text-ink placeholder:text-soft focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20 [&::-webkit-search-cancel-button]:hidden">
            <kbd class="pointer-events-none absolute right-4 top-1/2 hidden -translate-y-1/2 rounded-md border border-line px-1.5 py-0.5 text-xs text-mute sm:block">/</kbd>
        </form>
        <div data-search-panel class="fade-in absolute inset-x-0 top-full z-30 mt-2 hidden overflow-hidden rounded-2xl border border-line bg-elevated p-2 shadow-2xl">
            <p class="px-3 pb-1 pt-2 text-xs font-medium text-mute">People</p>
            @foreach ($people as $p)
                <a href="{{ route('profile', $p['handle']) }}" data-search-item data-text="{{ strtolower($p['name'].' '.$p['handle'].' '.$p['job']) }}" class="flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-card">
                    <x-avatar :user="$p" size="h-9 w-9" />
                    <span class="min-w-0"><span class="block truncate text-sm font-medium text-ink">{{ $p['name'] }}</span><span class="block truncate text-xs text-mute">{{ $p['job'] }}</span></span>
                </a>
            @endforeach
            @foreach (config('mock.groups') as $g)
                <a href="{{ route('communities.show', $g['slug']) }}" data-search-item data-text="{{ strtolower($g['name'].' group community') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-card">
                    <span class="grid h-9 w-9 place-items-center rounded-full bg-brand/20 text-accent"><x-icon name="users" size="w-4 h-4" /></span>
                    <span class="truncate text-sm font-medium text-ink">{{ $g['name'] }}</span>
                </a>
            @endforeach
            <p data-search-empty class="hidden px-3 py-4 text-sm text-mute">No matches. Press Enter to search everything.</p>
        </div>
    </div>

    <div class="hidden items-center gap-1 rounded-full border border-line bg-card p-1 sm:flex" role="group" aria-label="Theme">
        <button type="button" data-theme-btn="light" class="grid h-8 w-8 place-items-center rounded-full text-soft transition data-[active=true]:bg-brand data-[active=true]:text-white" aria-label="Light theme"><x-icon name="sun" size="w-[18px] h-[18px]" /></button>
        <button type="button" data-theme-btn="dark" class="grid h-8 w-8 place-items-center rounded-full text-soft transition data-[active=true]:bg-brand data-[active=true]:text-white" aria-label="Dark theme"><x-icon name="moon" size="w-[18px] h-[18px]" /></button>
    </div>
    <span class="hidden h-8 w-px bg-line sm:block"></span>

    <div class="relative shrink-0" data-dropdown>
        <button type="button" data-dropdown-trigger class="flex items-center gap-2 rounded-full p-1 hover:bg-card" aria-label="Account menu">
            <x-avatar :user="$me" size="h-11 w-11" online />
            <x-icon name="chevron-down" size="hidden w-5 h-5 text-soft sm:block" />
        </button>
        <div data-dropdown-menu class="fade-in absolute right-0 top-full z-30 mt-2 hidden w-64 rounded-2xl border border-line bg-elevated p-2 shadow-2xl">
            <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-xl p-2.5 hover:bg-card">
                <x-avatar :user="$me" size="h-11 w-11" />
                <span class="min-w-0"><span class="block truncate font-semibold text-ink">{{ $me['name'] }}</span><span class="block truncate text-xs text-mute">View your profile</span></span>
            </a>
            <div class="my-1.5 h-px bg-line"></div>
            <a href="{{ route('posts.create') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="pencil" size="w-4 h-4" />Create post</a>
            <a href="{{ route('notifications') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="bell" size="w-4 h-4" />Notifications</a>
            <button type="button" data-theme-toggle class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-soft hover:bg-card hover:text-ink sm:hidden"><x-icon name="moon" size="w-4 h-4" />Switch theme</button>
            <div class="my-1.5 h-px bg-line"></div>
            <a href="{{ route('login') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm text-error hover:bg-error/10"><x-icon name="logout" size="w-4 h-4" />Log out</a>
        </div>
    </div>
</header>
