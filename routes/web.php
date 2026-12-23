<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ConnectSphere — Phase 3A routes
|--------------------------------------------------------------------------
| Real: auth, profile, posts, friendships, search.
| Still mock-driven until Phase 3B: notifications, messages, communities.
*/

// ---- Public ----
Route::get('/', fn () => auth()->check() ? redirect()->route('home') : view('pages.landing'))->name('landing');

Route::middleware('guest')->group(function () {
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\AccountController::class, 'sendReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset', ['token' => $token]))->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\AccountController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:10,1')->name('register.store');
});

// ---- Signed-in area ----
// ---- Account: reachable before the email is verified ----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::view('/account', 'auth.account')->name('account');
    Route::put('/account/password', [\App\Http\Controllers\AccountController::class, 'password'])->middleware('throttle:6,1')->name('account.password');
    Route::put('/account/email', [\App\Http\Controllers\AccountController::class, 'email'])->middleware('throttle:6,1')->name('account.email');
    Route::delete('/account', [\App\Http\Controllers\AccountController::class, 'destroy'])->middleware('throttle:6,1')->name('account.destroy');

    Route::view('/email/verify', 'auth.verify')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('home')->with('status', 'Email verified.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', function (\Illuminate\Http\Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Verification link sent.');
    })->middleware('throttle:6,1')->name('verification.send');
});

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/home', HomeController::class)->name('home');

    // search
    Route::get('/explore', [ExploreController::class, 'index'])->name('explore');
    Route::get('/search/users', [ExploreController::class, 'suggest'])->middleware('throttle:60,1')->name('search.users');

    // profile (username in the URL, e.g. /profile/sarah.ahmed; no username = my own profile)
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/{user:username?}', [ProfileController::class, 'show'])->name('profile');

    // posts
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:30,1')->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'show'])->whereNumber('post')->name('posts.show');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->whereNumber('post')->name('posts.edit');
    Route::patch('/posts/{post}', [PostController::class, 'update'])->whereNumber('post')->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');

    // reactions
    Route::put('/posts/{post}/reaction', [\App\Http\Controllers\ReactionController::class, 'update'])->middleware('throttle:60,1')->name('reactions.update');
    Route::delete('/posts/{post}/reaction', [\App\Http\Controllers\ReactionController::class, 'destroy'])->middleware('throttle:60,1')->name('reactions.destroy');

    Route::post('/posts/{post}/comments', [\App\Http\Controllers\CommentController::class, 'store'])->middleware('throttle:60,1')->name('comments.store');
    Route::patch('/comments/{comment}', [\App\Http\Controllers\CommentController::class, 'update'])->middleware('throttle:60,1')->name('comments.update');
    Route::delete('/comments/{comment}', [\App\Http\Controllers\CommentController::class, 'destroy'])->middleware('throttle:60,1')->name('comments.destroy');
    Route::post('/comments/{comment}/like', [\App\Http\Controllers\CommentController::class, 'like'])->middleware('throttle:60,1')->name('comments.like');
    Route::post('/posts/{post}/bookmark', [\App\Http\Controllers\PostToggleController::class, 'bookmark'])->middleware('throttle:60,1')->name('posts.bookmark');
    Route::post('/posts/{post}/share', [\App\Http\Controllers\PostToggleController::class, 'share'])->middleware('throttle:60,1')->name('posts.share');

    Route::post('/stories', [\App\Http\Controllers\StoryController::class, 'store'])->middleware('throttle:10,1')->name('stories.store');
    Route::get('/stories/{story}/image', [\App\Http\Controllers\StoryController::class, 'image'])->middleware('throttle:120,1')->name('stories.image');
    Route::post('/stories/{story}/view', [\App\Http\Controllers\StoryController::class, 'view'])->middleware('throttle:120,1')->name('stories.view');

    // moderation, admin, hashtags
    Route::post('/report/{type}/{id}', [\App\Http\Controllers\ModerationController::class, 'report'])->whereIn('type', ['post', 'comment', 'user'])->whereNumber('id')->middleware('throttle:10,1')->name('report');
    Route::post('/users/{user:username}/block', [\App\Http\Controllers\ModerationController::class, 'block'])->name('users.block');
    Route::delete('/users/{user:username}/block', [\App\Http\Controllers\ModerationController::class, 'unblock'])->name('users.unblock');
    Route::get('/admin', [\App\Http\Controllers\AdminController::class, 'index'])->name('admin');
    Route::post('/admin/users/{user}', [\App\Http\Controllers\AdminController::class, 'toggle'])->name('admin.users');
    Route::post('/admin/reports/{report}', [\App\Http\Controllers\AdminController::class, 'review'])->whereNumber('report')->name('admin.reports');
    Route::get('/hashtags/{hashtag:name}', function (\App\Models\Hashtag $hashtag) {
        $posts = \App\Models\Post::visibleTo(auth()->user())
            ->whereHas('hashtags', fn ($q) => $q->whereKey($hashtag->id))
            ->with(['user.profile', 'images', 'group'])->withCount(['reactions', 'comments', 'sharedBy'])
            ->when(request('sort') === 'popular', fn ($q) => $q->orderByDesc('reactions_count'))->latest()->paginate(10)->withQueryString();

        return view('pages.hashtag', ['tag' => $hashtag, 'posts' => $posts]);
    })->name('hashtags.show');

    // friendships
    Route::get('/friends', [FriendshipController::class, 'index'])->name('friends');
    Route::post('/friends/{user:username}/request', [FriendshipController::class, 'store'])->middleware('throttle:30,1')->name('friends.request');
    Route::post('/friendships/{friendship}/accept', [FriendshipController::class, 'accept'])->name('friendships.accept');
    Route::post('/friendships/{friendship}/decline', [FriendshipController::class, 'decline'])->name('friendships.decline');
    Route::delete('/friendships/{friendship}', [FriendshipController::class, 'destroy'])->name('friendships.destroy');

    // ---- Phase 3B (still mock data) ----
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{notification}', [\App\Http\Controllers\NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/messages/{conversation?}', [\App\Http\Controllers\MessageController::class, 'index'])->name('messages');
    Route::post('/messages', [\App\Http\Controllers\MessageController::class, 'store'])->middleware('throttle:20,1')->name('messages.store');
    Route::post('/messages/{conversation}', [\App\Http\Controllers\MessageController::class, 'send'])->middleware('throttle:60,1')->name('messages.send');
    Route::get('/communities', [\App\Http\Controllers\GroupController::class, 'index'])->middleware('throttle:60,1')->name('communities');
    Route::post('/communities', [\App\Http\Controllers\GroupController::class, 'store'])->middleware('throttle:60,1')->name('communities.store');
    Route::get('/communities/{group:slug}', [\App\Http\Controllers\GroupController::class, 'show'])->middleware('throttle:60,1')->name('communities.show');
    Route::patch('/communities/{group:slug}', [\App\Http\Controllers\GroupController::class, 'update'])->middleware('throttle:60,1')->name('communities.update');
    Route::post('/communities/{group:slug}/join', [\App\Http\Controllers\GroupController::class, 'join'])->middleware('throttle:60,1')->name('communities.join');
    Route::delete('/communities/{group:slug}/leave', [\App\Http\Controllers\GroupController::class, 'leave'])->middleware('throttle:60,1')->name('communities.leave');
    Route::post('/communities/{group:slug}/members', [\App\Http\Controllers\GroupController::class, 'addMember'])->middleware('throttle:60,1')->name('communities.members.store');
    Route::patch('/communities/{group:slug}/members/{user}', [\App\Http\Controllers\GroupController::class, 'updateMember'])->middleware('throttle:60,1')->name('communities.members.update')->withoutScopedBindings();
    Route::post('/communities/{group:slug}/posts', [\App\Http\Controllers\GroupController::class, 'post'])->middleware('throttle:60,1')->name('communities.posts');

});
