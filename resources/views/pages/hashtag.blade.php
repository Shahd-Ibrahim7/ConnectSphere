@extends('layouts.app')
@section('title', '#'.$tag->name)

@section('content')
<h1 class="text-2xl font-bold text-ink">#{{ $tag->name }}</h1>
<p class="flex gap-4 text-sm text-accent"><a href="{{ route('hashtags.show', $tag->name) }}">Latest</a><a href="{{ route('hashtags.show', [$tag->name, 'sort' => 'popular']) }}">Popular</a></p>
@forelse ($posts as $post)<x-post-card :post="\App\Support\Ui::post($post)" />@empty<x-card><p class="text-soft">No posts you can see yet.</p></x-card>@endforelse
{{ $posts->links() }}
@endsection
