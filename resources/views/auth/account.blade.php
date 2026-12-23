@extends('layouts.guest')
@section('title', 'Account settings')

@section('content')
<div class="mx-auto w-full max-w-md space-y-6 p-4 py-10">
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Change password</h1>
@if (session('status'))<p class="mb-3 text-sm text-success">{{ session('status') }}</p>@endif
<a href="{{ route('home') }}" class="mb-4 block text-sm text-accent">Back to home</a>
<form method="POST" action="{{ route('account.password') }}" class="space-y-4">@csrf @method('PUT')
<x-input name="current_password" label="Current password" type="password"  required />
<x-input name="password" label="New password" type="password"  required />
<x-input name="password_confirmation" label="Confirm password" type="password"  required />
<x-button type="submit">Change password</x-button></form>
</x-card>
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Change email</h1>
<form method="POST" action="{{ route('account.email') }}" class="space-y-4">@csrf @method('PUT')
<x-input name="email" label="New email" type="email"  required />
<x-input name="email_password" label="Current password" type="password"  required />
<x-button type="submit">Change email</x-button></form>
</x-card>
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Blocked users</h1>
@foreach (\App\Models\User::whereIn('id', \Illuminate\Support\Facades\DB::table('user_blocks')->where('blocker_id', auth()->id())->select('blocked_id'))->get() as $b)
<form method="POST" action="{{ route('users.unblock', $b->username) }}" class="flex justify-between py-1 text-soft">@csrf @method('DELETE')<span>{{ $b->name }}</span><button class="text-accent">Unblock</button></form>
@endforeach
</x-card>
<x-card><h1 class="mb-4 text-xl font-bold text-ink">Delete account</h1>
<p class="mb-4 text-sm text-soft">This permanently removes your profile, posts and comments.</p>
<form method="POST" action="{{ route('account.destroy') }}" class="space-y-4">@csrf @method('DELETE')
<x-input name="delete_password" label="Current password" type="password"  required />
<x-button type="submit">Delete my account</x-button></form>
</x-card>
</div>
@endsection
