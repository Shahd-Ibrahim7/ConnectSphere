@extends('layouts.guest')
@section('title', 'Create account')

@section('content')
<div class="grid min-h-screen lg:grid-cols-2">
    <aside class="bg-hero-glow relative hidden overflow-hidden border-r border-line bg-sidebar p-12 lg:flex lg:flex-col">
        <a href="{{ route('landing') }}"><x-logo /></a>
        <div class="my-auto max-w-md">
            <h2 class="text-4xl font-bold leading-tight tracking-tight text-ink">Join a community that feels like yours.</h2>
            <ul class="mt-8 space-y-4 text-lg text-soft">
                @foreach (['Share photos, thoughts and stories', 'Find friends and join groups you care about', 'Choose who sees every post'] as $f)
                    <li class="flex items-center gap-3"><span class="grid h-7 w-7 place-items-center rounded-full bg-brand/25 text-accent"><x-icon name="check" size="w-4 h-4" :stroke="2.6" /></span>{{ $f }}</li>
                @endforeach
            </ul>
        </div>
        <p class="text-sm text-mute">© {{ date('Y') }} ConnectSphere</p>
    </aside>

    <main class="flex items-center justify-center px-5 py-12">
        <div class="w-full max-w-md">
            <a href="{{ route('landing') }}" class="mb-10 block lg:hidden"><x-logo /></a>
            <h1 class="text-3xl font-bold tracking-tight text-ink">Create your account</h1>
            <p class="mt-2 text-soft">It takes less than a minute.</p>

            <form action="{{ route('register.store') }}" method="POST" data-validate class="mt-8 space-y-4" novalidate>
                @csrf
                <x-input name="name" label="Full name" icon="user" placeholder="Yasmin Adel" :value="old('name')" :error="$errors->first('name')" data-rules="required|min:2" autocomplete="name" />
                <x-input name="username" label="Username" icon="at" placeholder="yasmin.adel" :value="old('username')" :error="$errors->first('username')" data-rules="required|min:3|username" hint="Letters, numbers, dots and underscores only." autocomplete="username" />
                <x-input name="email" type="email" label="Email" icon="mail" placeholder="you@example.com" :value="old('email')" :error="$errors->first('email')" data-rules="required|email" autocomplete="email" />
                <div>
                    <x-input name="password" type="password" label="Password" icon="lock" placeholder="At least 8 characters" :error="$errors->first('password')" data-rules="required|min:8" autocomplete="new-password" />
                    <div class="mt-2 flex gap-1.5" aria-hidden="true" data-strength>
                        @for ($i = 0; $i < 4; $i++)<span class="h-1.5 flex-1 rounded-full bg-elevated transition-colors"></span>@endfor
                    </div>
                    <p data-strength-label class="mt-1 text-xs text-mute">Use upper and lower case letters and numbers.</p>
                </div>
                <x-input name="password_confirmation" type="password" label="Confirm password" icon="lock" placeholder="Repeat your password" data-rules="required|match:password" autocomplete="new-password" />
                <div>
                    <label class="flex cursor-pointer items-start gap-2.5 text-sm text-soft"><input type="checkbox" name="terms" value="1" data-field="terms" data-rules="checked" @checked(old('terms')) class="mt-0.5 h-4 w-4 rounded border-line bg-elevated accent-[var(--primary)]"> <span>I agree to the Terms of Service and Privacy Policy.</span></label>
                    <p data-error-for="terms" class="{{ $errors->has('terms') ? '' : 'hidden' }} mt-1 text-xs text-error">{{ $errors->first('terms') }}</p>
                </div>
                <x-button type="submit" size="lg" class="w-full">Create account</x-button>
            </form>

            <p class="mt-8 text-center text-soft">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-accent hover:text-accent-light">Log in</a></p>
        </div>
    </main>
</div>
@endsection
