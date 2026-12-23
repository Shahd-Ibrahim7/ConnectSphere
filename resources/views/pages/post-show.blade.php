@extends('layouts.app')
@section('title', 'Post')

@section('content')
    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-soft hover:text-ink"><x-icon name="chevron-left" size="w-4 h-4" />Back to feed</a>
    <x-post-card :post="$card" expanded />
@endsection

@section('aside')
    <x-right-rail />
@endsection
