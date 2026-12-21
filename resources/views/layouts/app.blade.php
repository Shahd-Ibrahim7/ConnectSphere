@extends('layouts.base')

@section('body')
    <x-sidebar />
    <div class="lg:pl-[280px]">
        <div class="mx-auto w-full max-w-[1280px] px-4 pb-28 lg:px-8 lg:pb-10">
            <x-topbar />
            @hasSection('aside')
                <div class="mt-2 grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                    <main id="main" class="min-w-0 space-y-6">@yield('content')</main>
                    <aside class="hidden xl:block">
                        <div class="no-scrollbar sticky top-24 max-h-[calc(100vh-7rem)] overflow-y-auto pb-2">@yield('aside')</div>
                    </aside>
                </div>
            @else
                <main id="main" class="mt-2 min-w-0 space-y-6">@yield('content')</main>
            @endif
        </div>
    </div>
    <x-mobile-nav />

    {{-- Story viewer --}}
    <div id="story-viewer" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/85 p-4 backdrop-blur-md" role="dialog" aria-modal="true" aria-label="Story viewer">
        <button type="button" data-story-close class="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Close story"><x-icon name="x" /></button>
        <button type="button" data-story-prev class="absolute left-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Previous story"><x-icon name="chevron-left" /></button>
        <button type="button" data-story-step class="absolute right-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Next story"><x-icon name="chevron-right" /></button>
        <div class="relative aspect-[9/16] max-h-[88vh] w-full max-w-[420px] overflow-hidden rounded-3xl border border-white/10 bg-card">
            <img data-story-img src="" alt="" class="h-full w-full object-cover">
            <div class="absolute inset-x-0 top-0 bg-gradient-to-b from-black/70 to-transparent p-4">
                <div class="h-1 overflow-hidden rounded-full bg-white/25"><div data-story-progress class="h-full rounded-full bg-white"></div></div>
                <div class="mt-3 flex items-center gap-3"><img data-story-avatar src="" alt="" class="h-9 w-9 rounded-full object-cover ring-2 ring-accent"><span data-story-name class="font-semibold text-white"></span><span class="text-xs text-white/70">Just now</span></div>
            </div>
            <form data-story-reply class="absolute inset-x-0 bottom-0 flex items-center gap-2 bg-gradient-to-t from-black/70 to-transparent p-4 pt-10">
                <input type="text" placeholder="Reply to story…" class="h-11 flex-1 rounded-full border border-white/25 bg-black/30 px-4 text-sm text-white placeholder:text-white/60 backdrop-blur focus:border-accent focus:outline-none">
                <button type="submit" class="grid h-11 w-11 place-items-center rounded-full bg-brand text-white" aria-label="Send reply"><x-icon name="send" size="w-5 h-5" /></button>
            </form>
        </div>
    </div>
@endsection
