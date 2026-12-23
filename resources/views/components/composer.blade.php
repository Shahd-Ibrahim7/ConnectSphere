@props(['big' => false, 'demo' => false, 'next' => null])
@php
$me = \App\Support\Ui::me();
$id = $big ? 'big' : 'sm';
$tpl = ['id' => 'new', 'author' => $me, 'time' => 'Just now', 'privacy' => '__PRIVACY__', 'category' => 'life',
        'text' => '__TEXT__', 'image_url' => '__IMAGE__', 'reactions' => 0, 'shares' => 0, 'comments' => [], 'comments_count' => 0];
@endphp
<form {{ $attributes->merge(['class' => 'rounded-2xl border border-line bg-card p-5']) }} data-composer="true" @if ($demo) data-demo="true" action="#" onsubmit="return false" @else method="POST" action="{{ $postUrl ?? route('posts.store') }}" enctype="multipart/form-data" @endif novalidate>
    @unless ($demo)
        @csrf
        @if ($next)<input type="hidden" name="_next" value="{{ $next }}">@endif
    @endunless
    <div class="flex gap-4">
        <x-avatar :user="$me" size="h-12 w-12" online />
        <div class="min-w-0 flex-1">
            <textarea name="body" data-composer-text rows="{{ $big ? 5 : 1 }}" maxlength="2000" placeholder="What's on your mind?" aria-label="Post text"
                      class="w-full resize-none border-0 bg-transparent pt-3 text-[17px] text-ink placeholder:text-mute focus:outline-none focus:ring-0">{{ old('body') }}</textarea>
            <div data-composer-preview class="relative mt-3 hidden overflow-hidden rounded-xl border border-line">
                <img data-composer-preview-img src="" alt="Selected image preview" class="max-h-80 w-full object-cover">
                <button type="button" data-composer-remove aria-label="Remove image" class="absolute right-3 top-3 grid h-8 w-8 place-items-center rounded-full bg-black/60 text-white backdrop-blur hover:bg-error"><x-icon name="x" size="w-4 h-4" /></button>
            </div>
            <p data-composer-feeling class="mt-2 hidden text-sm text-accent-light"></p>
            @unless ($demo)
                @foreach (['body', 'image', 'visibility'] as $field)
                    @error($field)<p class="mt-2 text-sm text-error" role="alert">{{ $message }}</p>@enderror
                @endforeach
            @endunless
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-1 border-t border-line pt-3">
        <label class="flex h-10 cursor-pointer items-center gap-2 rounded-full px-3.5 text-[15px] font-medium text-soft transition hover:bg-elevated hover:text-ink">
            <x-icon name="image" size="w-6 h-6 text-accent" />Photo
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="sr-only" data-composer-file>
        </label>
        <span class="hidden h-6 w-px bg-line sm:block"></span>
        <button type="button" data-toast="Video uploads are not available yet." class="flex h-10 items-center gap-2 rounded-full px-3.5 text-[15px] font-medium text-soft transition hover:bg-elevated hover:text-ink"><x-icon name="video" size="w-6 h-6 text-accent" />Video</button>
        <span class="hidden h-6 w-px bg-line sm:block"></span>
        <div class="relative" data-dropdown>
            <button type="button" data-dropdown-trigger class="flex h-10 items-center gap-2 rounded-full px-3.5 text-[15px] font-medium text-soft transition hover:bg-elevated hover:text-ink"><x-icon name="smile" size="w-6 h-6 text-warning" />Feelings</button>
            <div data-dropdown-menu class="fade-in absolute left-0 top-full z-20 mt-1 hidden w-56 rounded-xl border border-line bg-elevated p-1.5 shadow-2xl">
                @foreach (['😊 Happy', '😍 Loved', '🤩 Excited', '😌 Relaxed', '🤔 Thoughtful', '🥳 Celebrating'] as $f)
                    <button type="button" data-feeling="{{ $f }}" class="flex w-full items-center rounded-lg px-3 py-2 text-sm text-soft hover:bg-card hover:text-ink">{{ $f }}</button>
                @endforeach
            </div>
        </div>
        <div class="ml-auto flex items-center gap-3">
            <span data-composer-counter class="hidden text-xs text-mute sm:inline">0/2000</span>
            <label class="sr-only" for="composer-privacy-{{ $id }}">Audience</label>
            <select name="visibility" id="composer-privacy-{{ $id }}" data-composer-privacy class="h-10 rounded-full border border-line bg-elevated pl-3 pr-8 text-sm text-soft focus:border-accent focus:outline-none">
                <option value="public" @selected(old('visibility', 'public') === 'public')>🌍 Public</option>
                <option value="friends" @selected(old('visibility') === 'friends')>👥 Friends only</option>
            </select>
            <button type="{{ $demo ? 'button' : 'submit' }}" data-composer-submit disabled class="inline-flex h-11 items-center gap-2 rounded-full bg-brand px-6 text-[15px] font-semibold text-white shadow-[0_6px_20px_-6px_rgb(104_72_232/.8)] transition hover:bg-brand-hover active:scale-[.97] disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none"><x-icon name="send" size="w-[18px] h-[18px]" />Post</button>
        </div>
    </div>
    @if ($demo)<template data-post-template><x-post-card :post="$tpl" /></template>@endif
</form>
