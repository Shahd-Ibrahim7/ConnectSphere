@extends('layouts.guest')
@section('title', 'Forgot password')

@section('content')
<div class="mx-auto w-full max-w-md space-y-6 p-4 py-10">
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Forgot password</h1>
@if (session('status'))<p class="mb-3 text-sm text-success">{{ session('status') }}</p>@endif
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">@csrf 
<x-input name="email" label="Email" type="email"  required />
<x-button type="submit">Send reset link</x-button></form>
</x-card>
</div>
@endsection
