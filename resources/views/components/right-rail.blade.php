@php
$users = config('mock.users');
@endphp
<div class="space-y-6">
    <x-card>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-semibold text-ink">Suggested Friends</h2>
            <a href="{{ route('friends') }}" class="flex items-center gap-1 text-sm font-medium text-accent hover:text-accent-light">See All <x-icon name="arrow-right" size="w-4 h-4" /></a>
        </div>
        <div class="space-y-4">
            @foreach (config('mock.suggested') as $k)
                <x-user-row :user="$users[$k]">
                    <button type="button" data-follow class="h-9 rounded-full bg-brand px-4 text-sm font-semibold text-white transition hover:bg-brand-hover data-[on=true]:bg-elevated data-[on=true]:text-soft">Follow</button>
                </x-user-row>
            @endforeach
        </div>
    </x-card>

    <x-card>
        <h2 class="mb-3 flex items-center gap-2.5 text-xl font-semibold text-ink"><x-icon name="flame" size="w-6 h-6 text-orange-400" fill="currentColor" :stroke="1" />Trending Topics</h2>
        <ul class="divide-y divide-line/60">
            @foreach (config('mock.topics') as $t)
                <li><a href="{{ route('explore', ['q' => $t['tag']]) }}" class="group flex items-center justify-between py-3">
                    <span><span class="block font-semibold text-accent group-hover:text-accent-light">#{{ $t['tag'] }}</span><span class="text-[13px] text-mute">{{ $t['posts'] }} posts</span></span>
                    <x-icon name="chevron-right" size="w-5 h-5 text-mute transition group-hover:translate-x-0.5 group-hover:text-ink" />
                </a></li>
            @endforeach
        </ul>
    </x-card>

    <a href="{{ route('landing') }}" class="promo-blob relative block overflow-hidden rounded-2xl border border-line p-5 transition hover:border-accent/60">
        <x-logo size="h-14 w-14" text="text-lg" />
    </a>
</div>
