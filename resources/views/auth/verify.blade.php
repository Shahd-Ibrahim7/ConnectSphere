@extends('layouts.guest')
@section('title', 'Verify email')

@section('content')
<div class="mx-auto w-full max-w-md space-y-6 p-4 py-10">
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Verify your email</h1>
@if (session('status'))<p class="mb-3 text-sm text-success">{{ session('status') }}</p>@endif
<p class="mb-4 text-soft">We sent a link to {{ auth()->user()->email }}.</p>
<form method="POST" action="{{ route('verification.send') }}" class="space-y-4">@csrf 
<x-button type="submit">Resend link</x-button></form>
<a href="{{ route('account') }}" class="mt-4 block text-sm text-accent">Wrong address? Change it</a>
<form method="POST" action="{{ route('logout') }}" class="space-y-4">@csrf 
<x-button type="submit">Log out</x-button></form>
</x-card>
</div>
@endsection
