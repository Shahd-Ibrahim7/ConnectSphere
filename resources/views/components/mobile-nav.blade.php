<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-line bg-sidebar/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl lg:hidden" aria-label="Quick navigation">
    @foreach ([['home', 'home', 'Home'], ['explore', 'compass', 'Explore'], ['posts.create', 'plus', 'Post'], ['notifications', 'bell', 'Alerts'], ['profile', 'user', 'Profile']] as [$r, $ic, $lb])
        @php $on = request()->routeIs($r); @endphp
        @if ($r === 'posts.create')
            <a href="{{ route($r) }}" class="flex items-center justify-center" aria-label="Create post"><span class="-mt-5 grid h-12 w-12 place-items-center rounded-full bg-brand text-white glow"><x-icon :name="$ic" size="w-6 h-6" :stroke="2.2" /></span></a>
        @else
            <a href="{{ route($r) }}" class="flex flex-col items-center gap-0.5 py-2.5 text-[11px] font-medium {{ $on ? 'text-accent' : 'text-mute' }}"><x-icon :name="$ic" size="w-6 h-6" />{{ $lb }}</a>
        @endif
    @endforeach
</nav>
