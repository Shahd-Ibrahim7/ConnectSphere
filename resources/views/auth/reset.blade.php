@extends('layouts.guest')
@section('title', 'Reset password')

@section('content')
<div class="mx-auto w-full max-w-md space-y-6 p-4 py-10">
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Choose a new password</h1>
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">@csrf 
<input type="hidden" name="token" value="{{ $token }}">
<x-input name="email" label="Email" type="email" :value="request('email')" required />
<x-input name="password" label="New password" type="password"  required />
<x-input name="password_confirmation" label="Confirm password" type="password"  required />
<x-button type="submit">Reset password</x-button></form>
</x-card>
</div>
@endsection
