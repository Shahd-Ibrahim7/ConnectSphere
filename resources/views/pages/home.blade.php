@extends('layouts.app')
@section('title', 'Home')

@section('content')
    <x-composer />
    <x-stories />
    <div id="feed" data-feed class="space-y-6">
        @foreach (config('mock.posts') as $post)
            <x-post-card :post="$post" />
        @endforeach
    </div>
    <p class="py-4 text-center text-sm text-mute">You are all caught up. 🎉</p>
@endsection

@section('aside')
    <x-right-rail />
@endsection
