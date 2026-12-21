<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'ConnectSphere') · ConnectSphere</title>
    <meta name="description" content="ConnectSphere — Connect. Share. Belong.">
    <meta name="theme-color" content="#131520">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>try{var t=localStorage.getItem('cs-theme');if(t){document.documentElement.setAttribute('data-theme',t)}}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-main font-sans text-ink antialiased"
      data-me-name="{{ config('mock.users.'.config('mock.me').'.name') }}"
      data-me-avatar="{{ asset('images/avatars/'.config('mock.users.'.config('mock.me').'.avatar')) }}"
      data-profile-url="{{ route('profile') }}"
      data-home-url="{{ route('home') }}">
    @yield('body')
    <div id="toasts" class="pointer-events-none fixed bottom-24 left-1/2 z-[80] flex -translate-x-1/2 flex-col items-center gap-2 px-4 lg:bottom-6" aria-live="polite"></div>
</body>
</html>
