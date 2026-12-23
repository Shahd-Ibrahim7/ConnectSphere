@extends('layouts.guest')
@section('title', $title)

@section('content')
<main class="bg-hero-glow grid min-h-screen place-items-center px-5 py-16">
    <div class="w-full max-w-md text-center">
        <a href="{{ url('/') }}" class="mb-10 inline-block"><x-logo /></a>
        <p class="text-6xl font-extrabold tracking-tight text-accent">{{ $code }}</p>
        <h1 class="mt-4 text-2xl font-bold text-ink">{{ $title }}</h1>
        <p class="mt-3 text-soft">{{ $message }}</p>
        <div class="mt-8 flex justify-center gap-3">
            <x-button :href="auth()->check() ? route('home') : url('/')">{{ auth()->check() ? 'Back to your feed' : 'Go home' }}</x-button>
            <x-button variant="secondary" href="javascript:history.back()">Go back</x-button>
        </div>
    </div>
</main>
@endsection
