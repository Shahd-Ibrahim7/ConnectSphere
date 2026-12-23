<?php

namespace App\Providers;

use App\Models\Hashtag;
use App\Services\FriendshipService;
use App\Support\NavCounts;
use App\Support\Ui;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(NavCounts::class); // one instance per request
    }

    public function boot(): void
    {
        \App\Support\Notify::register();
        // Policies (PostPolicy, FriendshipPolicy, UserPolicy) are auto-discovered by naming convention.

        // Right-hand widgets shown on most pages: people you may know + trending hashtags.
        View::composer('components.right-rail', function ($view) {
            $me = auth()->user();
            if (! $me) {
                return;
            }
            $view->with([
                'suggested' => app(FriendshipService::class)->suggestions($me, 3)->map(fn ($u) => Ui::user($u))->all(),
                'topics' => Hashtag::query()->withCount('posts')->having('posts_count', '>', 0)->orderByDesc('posts_count')->orderBy('name')->limit(4)->get(),
            ]);
        });
    }
}
