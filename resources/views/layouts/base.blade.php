<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'ConnectSphere') · ConnectSphere</title>
    <meta name="base-url" content="{{ url('/') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="ConnectSphere — Connect. Share. Belong.">
    <meta name="theme-color" content="#131520">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>try{var t=localStorage.getItem('cs-theme');if(t){document.documentElement.setAttribute('data-theme',t)}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php $meUi = \App\Support\Ui::me(); @endphp
<body class="min-h-screen bg-main font-sans text-ink antialiased"
      data-me-name="{{ $meUi['name'] ?? '' }}"
      data-me-avatar="{{ $meUi['avatar_url'] ?? '' }}"
      data-search-url="{{ route('search.users') }}"
      data-profile-url="{{ route('profile') }}"
      data-home-url="{{ route('home') }}">
    @yield('body')
    @if (session('status'))<div class="hidden" data-flash="{{ session('status') }}"></div>@endif
    @if (session('error'))<div class="hidden" data-flash="{{ session('error') }}" data-flash-type="error"></div>@endif
    <div id="toasts" class="pointer-events-none fixed bottom-24 left-1/2 z-[80] flex -translate-x-1/2 flex-col items-center gap-2 px-4 lg:bottom-6" aria-live="polite"></div>
</body>
</html>
