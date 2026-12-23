@php
$suggested = $suggested ?? [];
$topics = $topics ?? collect();
@endphp
<div class="space-y-6">
    <x-card>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold text-ink">Suggested Friends</h2>
            <a href="{{ route('friends', ['tab' => 'suggestions']) }}" class="flex items-center gap-1 text-sm font-medium text-accent hover:text-accent-light">See All <x-icon name="arrow-right" size="w-4 h-4" /></a>
        </div>
        <div class="space-y-4">
            @forelse ($suggested as $u)
                <x-user-row :user="$u">
                    <x-friend-button :user="$u" relation="none" />
                </x-user-row>
            @empty
                <p class="text-sm text-soft">No suggestions right now. Check back after you add a few friends.</p>
            @endforelse
        </div>
    </x-card>

    <x-card>
        <h2 class="mb-3 flex items-center gap-2.5 text-xl font-semibold text-ink"><x-icon name="flame" size="w-6 h-6 text-orange-400" fill="currentColor" :stroke="1" />Trending Topics</h2>
        <ul class="divide-y divide-line/60">
            @forelse ($topics as $t)
                <li><a href="{{ route('explore', ['tag' => $t->name]) }}" class="group flex items-center justify-between py-3">
                    <span><span class="block font-semibold text-accent group-hover:text-accent-light">#{{ $t->name }}</span><span class="text-[13px] text-mute">{{ number_format($t->posts_count) }} {{ \Illuminate\Support\Str::plural('post', $t->posts_count) }}</span></span>
                    <x-icon name="chevron-right" size="w-5 h-5 text-mute transition group-hover:translate-x-0.5 group-hover:text-ink" />
                </a></li>
            @empty
                <li class="py-3 text-sm text-soft">Hashtags used in posts will trend here.</li>
            @endforelse
        </ul>
    </x-card>

    <a href="{{ route('home') }}" class="promo-blob relative block overflow-hidden rounded-2xl border border-line p-5 transition hover:border-accent/60">
        <x-logo size="h-14 w-14" text="text-lg" />
    </a>
</div>
