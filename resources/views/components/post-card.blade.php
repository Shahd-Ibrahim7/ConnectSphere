@props(['post', 'expanded' => false])
@php
$users = config('mock.users');
$u = $users[$post['user']];
$me = $users[config('mock.me')];
$img = $post['image_url'] ?? (! empty($post['image']) ? asset('images/posts/'.$post['image'].'.svg') : null);
$privacyLabels = ['public' => 'Public', 'friends' => 'Friends only', 'group' => 'Group'];
$text = e($post['text'] ?? '');
$text = preg_replace('/#(\w+)/u', '<a href="'.route('explore').'" class="font-medium text-accent hover:underline">#$1</a>', $text);
$comments = $post['comments'] ?? [];
$group = $post['group'] ?? null;
@endphp
<article data-post data-post-id="{{ $post['id'] }}" data-category="{{ $post['category'] ?? 'life' }}" data-filter-item="feed"
         class="fade-in rounded-2xl border border-line bg-card shadow-[0_10px_30px_-18px_rgb(0_0_0/.6)]">
    <header class="flex items-center gap-3 px-5 pt-5">
        <a href="{{ route('profile', $u['handle']) }}"><x-avatar :user="$u" size="h-12 w-12" /></a>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2">
                <a href="{{ route('profile', $u['handle']) }}" class="text-[17px] font-semibold text-ink hover:text-accent-light">{{ $u['name'] }}</a>
                @if ($group)<span class="text-sm text-mute">in</span><a href="{{ route('communities.show', $group['slug']) }}" class="text-sm font-medium text-accent hover:underline">{{ $group['name'] }}</a>@endif
            </div>
            <p class="flex items-center gap-1.5 text-[13px] text-mute">
                <span>{{ $post['time'] }}</span><span aria-hidden="true">•</span>
                <span data-privacy title="{{ $privacyLabels[$post['privacy']] ?? '' }}" class="inline-flex">
                    <x-icon name="globe" size="w-3.5 h-3.5" data-p="public" class="{{ $post['privacy'] === 'public' ? '' : 'hidden' }}" />
                    <x-icon name="users" size="w-3.5 h-3.5" data-p="friends" class="{{ $post['privacy'] === 'friends' ? '' : 'hidden' }}" />
                </span>
            </p>
        </div>
        <div class="relative" data-dropdown>
            <button type="button" data-dropdown-trigger class="grid h-9 w-9 place-items-center rounded-full text-soft hover:bg-elevated hover:text-ink" aria-label="Post options"><x-icon name="dots" /></button>
            <div data-dropdown-menu class="fade-in absolute right-0 top-full z-20 mt-1 hidden w-52 rounded-xl border border-line bg-elevated p-1.5 shadow-2xl">
                <button type="button" data-bookmark-menu class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="bookmark" size="w-4 h-4" />Save post</button>
                <button type="button" data-copy-link="{{ route('posts.show', $post['id']) }}" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="link" size="w-4 h-4" />Copy link</button>
                <button type="button" data-hide-post class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink"><x-icon name="eye-off" size="w-4 h-4" />Hide post</button>
                @if ($post['user'] === config('mock.me'))
                    <button type="button" data-delete-post class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-error hover:bg-error/10"><x-icon name="trash" size="w-4 h-4" />Delete post</button>
                @else
                    <button type="button" data-report-post class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-error hover:bg-error/10"><x-icon name="flag" size="w-4 h-4" />Report post</button>
                @endif
            </div>
        </div>
    </header>

    <p data-post-text class="whitespace-pre-line px-5 pt-3 text-[17px] leading-relaxed text-ink">{!! $text !!}</p>

    @if ($img)
        <a href="{{ route('posts.show', $post['id']) }}" data-post-media class="mx-5 mt-3 block overflow-hidden rounded-xl bg-elevated">
            <img src="{{ $img }}" alt="Post image by {{ $u['name'] }}" loading="lazy" class="aspect-[16/8] w-full object-cover transition duration-500 hover:scale-[1.02]">
        </a>
    @endif

    <div class="flex items-center justify-between gap-3 px-5 pt-3.5 text-sm text-soft">
        <div class="flex items-center gap-2">
            <span class="flex -space-x-1.5">
                <span class="grid h-6 w-6 place-items-center rounded-full border-2 border-card bg-brand/40 text-[11px]">👍</span>
                <span class="grid h-6 w-6 place-items-center rounded-full border-2 border-card bg-error/30 text-[11px]">❤️</span>
                <span class="grid h-6 w-6 place-items-center rounded-full border-2 border-card bg-warning/30 text-[11px]">💡</span>
            </span>
            <span data-reaction-count data-base="{{ $post['reactions'] }}" class="font-medium">{{ $post['reactions'] }}</span>
        </div>
        <div class="flex items-center gap-2 text-[13px] text-mute">
            <button type="button" data-toggle-comments class="hover:text-ink hover:underline"><span data-comment-count>{{ $post['comments_count'] ?? count($comments) }}</span> comments</button>
            <span aria-hidden="true">•</span>
            <span>{{ $post['shares'] ?? 0 }} shares</span>
        </div>
    </div>

    <div class="mx-5 mt-3 grid grid-cols-[1fr_1fr_1fr_auto] items-center gap-1 border-t border-line py-1.5">
        <div class="group/react relative" data-react>
            <button type="button" data-like-btn class="flex h-11 w-full items-center justify-center gap-2 rounded-xl text-[15px] font-medium text-soft transition hover:bg-elevated hover:text-ink">
                <x-icon name="thumb" size="w-5 h-5" /><span data-like-label>Like</span>
            </button>
            <div data-picker class="invisible absolute bottom-full left-0 z-20 mb-1 flex gap-1 rounded-full border border-line bg-elevated p-1.5 opacity-0 shadow-2xl transition delay-100 group-hover/react:visible group-hover/react:opacity-100 group-focus-within/react:visible group-focus-within/react:opacity-100 data-[open=true]:visible data-[open=true]:opacity-100">
                @foreach (['like' => ['👍', 'Like'], 'love' => ['❤️', 'Love'], 'insightful' => ['💡', 'Insightful'], 'celebrate' => ['🎉', 'Celebrate']] as $key => [$emoji, $label])
                    <button type="button" data-reaction="{{ $key }}" title="{{ $label }}" aria-label="{{ $label }}" class="grid h-10 w-10 place-items-center rounded-full text-2xl transition hover:-translate-y-1 hover:scale-125">{{ $emoji }}</button>
                @endforeach
            </div>
        </div>
        <button type="button" data-toggle-comments class="flex h-11 items-center justify-center gap-2 rounded-xl text-[15px] font-medium text-soft transition hover:bg-elevated hover:text-ink"><x-icon name="comment" />Comment</button>
        <button type="button" data-copy-link="{{ route('posts.show', $post['id']) }}" class="flex h-11 items-center justify-center gap-2 rounded-xl text-[15px] font-medium text-soft transition hover:bg-elevated hover:text-ink"><x-icon name="share" />Share</button>
        <button type="button" data-bookmark class="grid h-11 w-11 place-items-center rounded-xl text-soft transition hover:bg-elevated hover:text-ink" aria-label="Save post"><x-icon name="bookmark" /></button>
    </div>

    <section data-comments class="{{ $expanded ? '' : 'hidden' }} border-t border-line px-5 py-4">
        <ul data-comment-list class="space-y-3.5">
            @foreach ($comments as $c)
                @php $cu = $users[$c['user']]; @endphp
                <li class="flex gap-3" data-comment>
                    <a href="{{ route('profile', $cu['handle']) }}"><x-avatar :user="$cu" size="h-9 w-9" /></a>
                    <div class="min-w-0">
                        <div class="inline-block rounded-2xl bg-elevated px-3.5 py-2">
                            <a href="{{ route('profile', $cu['handle']) }}" class="text-sm font-semibold text-ink hover:text-accent-light">{{ $cu['name'] }}</a>
                            <p class="text-[15px] text-soft">{{ $c['text'] }}</p>
                        </div>
                        <div class="mt-1 flex items-center gap-3 px-2 text-xs text-mute">
                            <button type="button" data-comment-like data-likes="{{ $c['likes'] }}" class="font-semibold hover:text-accent data-[on=true]:text-accent">Like<span data-likes-label>{{ $c['likes'] ? ' · '.$c['likes'] : '' }}</span></button>
                            <button type="button" data-reply="{{ $cu['name'] }}" class="font-semibold hover:text-accent">Reply</button>
                            <span>{{ $c['time'] }}</span>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
        <form data-comment-form class="mt-4 flex items-center gap-3">
            <x-avatar :user="$me" size="h-9 w-9" />
            <div class="relative flex-1">
                <input type="text" data-comment-input placeholder="Write a comment…" autocomplete="off" class="h-10 w-full rounded-full border border-line bg-elevated pl-4 pr-12 text-sm text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20">
                <button type="submit" data-comment-send disabled aria-label="Send comment" class="absolute right-1.5 top-1/2 grid h-7 w-7 -translate-y-1/2 place-items-center rounded-full bg-brand text-white transition disabled:bg-transparent disabled:text-mute"><x-icon name="send" size="w-3.5 h-3.5" /></button>
            </div>
        </form>
    </section>
</article>
