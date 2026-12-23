@php
$me = \App\Support\Ui::user(auth()->user());
$stories = \App\Models\Story::active()->visibleTo(auth()->user())->with('user.profile')->latest('created_at')->get();
@endphp
<x-card pad="p-4" class="overflow-hidden">
    <div class="mb-3 flex items-center justify-between px-1">
        <div class="flex items-center gap-4">
            <h2 class="text-lg font-semibold text-ink">Stories</h2>
            <span class="hidden h-0.5 w-24 rounded-full bg-gradient-to-r from-brand to-transparent sm:block"></span>
        </div>
        <a href="{{ route('explore') }}" class="flex items-center gap-1 text-sm font-medium text-accent hover:text-accent-light">See All <x-icon name="arrow-right" size="w-4 h-4" /></a>
    </div>
    <div class="relative">
        <div data-story-strip class="no-scrollbar -mx-1 flex gap-3 overflow-x-auto px-1 pb-1">
            <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data" class="shrink-0">@csrf
            <label class="block relative h-40 w-[8.25rem] shrink-0 cursor-pointer overflow-hidden rounded-2xl border border-line transition hover:-translate-y-0.5 hover:border-accent/60">
                <img src="{{ asset('images/stories/sunset.svg') }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-70">
                <input type="file" accept="image/*" class="sr-only" name="story" data-add-story required>
                <span class="absolute left-1/2 top-[38%] grid h-11 w-11 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-main/80 text-white backdrop-blur"><x-icon name="plus" size="w-6 h-6" /></span>
                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent px-3 pb-2.5 pt-8 text-sm font-medium text-white">Add Story</span>
            </label>
            </form>
            @foreach ($stories as $i => $s)
                @php $su = \App\Support\Ui::user($s->user); $img = route('stories.image', $s); @endphp
                <button type="button" data-story data-index="{{ $i }}" data-id="{{ $s->id }}" data-name="{{ $su['name'] }}" data-avatar="{{ $su['avatar_url'] ?? '' }}" data-image="{{ $img }}"
                        class="relative h-40 w-[8.25rem] shrink-0 overflow-hidden rounded-2xl border border-line text-left transition hover:-translate-y-0.5 hover:border-accent/60">
                    <img src="{{ $img }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
                    <span class="story-ring absolute left-2.5 top-2.5 grid h-10 w-10 place-items-center rounded-full p-[2.5px]"><img src="{{ $su['avatar_url'] ?? '' }}" alt="" class="h-full w-full rounded-full border-2 border-card object-cover"></span>
                    <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/75 to-transparent px-3 pb-2.5 pt-10 text-sm font-medium text-white">{{ $su['name'] }}</span>
                </button>
            @endforeach
        </div>
        <button type="button" data-story-next aria-label="Next stories" class="absolute right-0 top-1/2 hidden h-9 w-9 -translate-y-1/2 place-items-center rounded-full border border-line bg-elevated text-ink shadow-lg hover:bg-brand sm:grid"><x-icon name="chevron-right" /></button>
    </div>
    @error('story')<p class="mt-2 px-1 text-sm text-error">{{ $message }}</p>@enderror
</x-card>
