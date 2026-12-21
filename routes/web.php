<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ConnectSphere — Phase 1 (frontend only)
|--------------------------------------------------------------------------
| Every route renders a Blade page filled with mock data from config/mock.php.
| No authentication, controllers or database yet; Phase 2 replaces these closures.
*/

// Public
Route::view('/', 'pages.landing')->name('landing');
Route::view('/login', 'pages.login')->name('login');
Route::view('/register', 'pages.register')->name('register');

// App
Route::view('/home', 'pages.home')->name('home');
Route::view('/explore', 'pages.explore')->name('explore');
Route::view('/friends', 'pages.friends')->name('friends');
Route::view('/notifications', 'pages.notifications')->name('notifications');
Route::view('/messages', 'pages.messages')->name('messages');
Route::view('/communities', 'pages.communities')->name('communities');

Route::get('/communities/{slug}', function (string $slug) {
    $group = collect(config('mock.groups'))->firstWhere('slug', $slug);
    abort_unless($group, 404);

    return view('pages.community-show', ['group' => $group]);
})->name('communities.show');

Route::get('/profile/{handle?}', function (?string $handle = null) {
    $users = collect(config('mock.users'));
    $profile = $handle ? $users->firstWhere('handle', $handle) : $users[config('mock.me')];
    abort_unless($profile, 404);

    return view('pages.profile', ['profile' => $profile]);
})->name('profile');

Route::view('/posts/create', 'pages.posts-create')->name('posts.create');

Route::get('/posts/{id}', function (int $id) {
    $post = collect(config('mock.posts'))->firstWhere('id', $id);
    abort_unless($post, 404);

    return view('pages.post-show', ['post' => $post]);
})->whereNumber('id')->name('posts.show');
