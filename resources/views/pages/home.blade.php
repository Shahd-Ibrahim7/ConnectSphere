@extends('layouts.app')
@section('title', 'Home')

@section('content')
    <x-composer />
    <x-stories />
    <div id="feed" data-feed class="space-y-6">
        @forelse ($cards as $card)
            <x-post-card :post="$card" />
        @empty
            <x-card class="py-14 text-center">
                <span class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-brand/15 text-accent"><x-icon name="sparkles" size="w-7 h-7" /></span>
                <p class="mt-4 text-lg font-semibold text-ink">Your feed is quiet</p>
                <p class="mx-auto mt-1 max-w-sm text-soft">Write your first post above, or find people to follow along with.</p>
                <x-button :href="route('explore', ['tab' => 'people'])" class="mt-5" icon="user-plus">Find friends</x-button>
            </x-card>
        @endforelse
    </div>
    <x-pager :paginator="$posts" />
@endsection

@section('aside')
    <x-right-rail />
@endsection
