@extends('layouts.guest')
@section('title', 'Log in')

@section('content')
@php $u = array_fill_keys(['sarah','ali','mona','omar','nour','dina','karim'], ['name' => 'Member', 'handle' => '', 'avatar_url' => asset(\App\Support\Ui::DEFAULT_AVATAR)]); @endphp
<div class="grid min-h-screen lg:grid-cols-2">
    <aside class="bg-hero-glow relative hidden overflow-hidden border-r border-line bg-sidebar p-12 lg:flex lg:flex-col">
        <a href="{{ route('landing') }}"><x-logo /></a>
        <div class="my-auto max-w-md">
            <h2 class="text-4xl font-bold leading-tight tracking-tight text-ink">Pick up right where your friends left off.</h2>
            <p class="mt-4 text-lg text-soft">Your feed, your stories and your communities are waiting.</p>
            <div class="mt-10 space-y-3">
                @foreach ([['sarah', 'Friends share new photos'], ['dina', 'Replies to your comments'], ['karim', 'New friend requests']] as [$k, $t])
                    <div class="flex items-center gap-3 rounded-2xl border border-line bg-card/80 p-3.5 backdrop-blur">
                        <x-avatar :user="$u[$k]" size="h-11 w-11" /><span class="text-[15px] text-ink">{{ $t }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        <p class="text-sm text-mute">© {{ date('Y') }} ConnectSphere</p>
    </aside>

    <main class="flex items-center justify-center px-5 py-12">
        <div class="w-full max-w-md">
            <a href="{{ route('landing') }}" class="mb-10 block lg:hidden"><x-logo /></a>
            <h1 class="text-3xl font-bold tracking-tight text-ink">Welcome back</h1>
            <p class="mt-2 text-soft">Log in to continue to ConnectSphere.</p>

            <form action="{{ route('login.store') }}" method="POST" data-validate class="mt-8 space-y-5" novalidate>
                @csrf
                @if (session('status'))<x-alert type="success">{{ session('status') }}</x-alert>@endif
                <x-input name="login" type="text" label="Email or username" icon="mail" placeholder="you@example.com" :value="old('login')" :error="$errors->first('login')" required data-rules="required" autocomplete="username" autofocus />
                <x-input name="password" type="password" label="Password" icon="lock" placeholder="Your password" :error="$errors->first('password')" required data-rules="required" autocomplete="current-password" />
                <div class="flex items-center justify-between text-sm">
                    <label class="flex cursor-pointer items-center gap-2 text-soft"><input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-line bg-elevated accent-[var(--primary)]"> Remember me</label>
                    <a href="{{ route('password.request') }}" class="font-medium text-accent hover:text-accent-light">Forgot password?</a>
                </div>
                <x-button type="submit" size="lg" class="w-full">Log in</x-button>
            </form>

            <p class="mt-8 text-center text-soft">New to ConnectSphere? <a href="{{ route('register') }}" class="font-semibold text-accent hover:text-accent-light">Create an account</a></p>
        </div>
    </main>
</div>
@endsection
