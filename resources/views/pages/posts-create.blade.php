@extends('layouts.app')
@section('title', 'Create post')

@section('content')
<div class="grid gap-6 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
    <div>
        <h1 class="text-2xl font-bold text-ink">Create post</h1>
        <p class="mb-5 mt-1 text-soft">Write something, add a photo and choose who can see it.</p>
        <x-composer big data-live="true" />
        <x-card class="mt-5" pad="p-4">
            <p class="flex items-start gap-2.5 text-sm text-soft"><x-icon name="shield" size="mt-0.5 w-5 h-5 text-accent" />Posts set to <strong class="font-semibold text-ink">Friends only</strong> are visible just to your accepted friends. Public posts appear for everyone.</p>
        </x-card>
    </div>

    <div>
        <h2 class="mb-5 text-lg font-semibold text-ink xl:mt-[3.75rem]">Live preview</h2>
        @php $me = config('mock.users')[config('mock.me')]; @endphp
        <x-card pad="p-0" class="overflow-hidden" data-live-preview="true">
            <div class="flex items-center gap-3 p-5">
                <x-avatar :user="$me" size="h-12 w-12" />
                <div><p class="font-semibold text-ink">{{ $me['name'] }}</p><p class="text-[13px] text-mute">Just now · <span data-preview-privacy>Public</span></p></div>
            </div>
            <p data-preview-text class="whitespace-pre-line px-5 pb-4 text-[17px] text-ink"><span class="text-mute">Your post will appear here…</span></p>
            <img data-preview-image src="" alt="Preview image" class="hidden aspect-[16/9] w-full object-cover">
            <div class="flex items-center gap-6 border-t border-line px-5 py-3 text-sm text-mute"><span class="flex items-center gap-2"><x-icon name="thumb" size="w-4 h-4" />Like</span><span class="flex items-center gap-2"><x-icon name="comment" size="w-4 h-4" />Comment</span><span class="flex items-center gap-2"><x-icon name="share" size="w-4 h-4" />Share</span></div>
        </x-card>
        <div data-feed class="mt-6 space-y-6"></div>
    </div>
</div>
@endsection
