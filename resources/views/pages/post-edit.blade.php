@extends('layouts.app')
@section('title', 'Edit post')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <a href="{{ route('posts.show', $post) }}" class="inline-flex items-center gap-2 text-sm font-medium text-soft hover:text-ink"><x-icon name="chevron-left" size="w-4 h-4" />Back to post</a>
    <div><h1 class="text-2xl font-bold text-ink">Edit post</h1><p class="mt-1 text-soft">Change the text, the audience or the photo.</p></div>

    <x-card>
        <form method="POST" action="{{ route('posts.update', $post) }}" enctype="multipart/form-data" class="space-y-5" novalidate>
            @csrf @method('PATCH')
            <div class="space-y-1.5">
                <label for="body" class="text-sm font-medium text-soft">Text</label>
                <textarea id="body" name="body" rows="6" maxlength="2000" class="w-full resize-y rounded-xl border border-line bg-elevated p-4 text-[16px] text-ink placeholder:text-mute focus:border-accent focus:outline-none focus:ring-4 focus:ring-brand/20" placeholder="What's on your mind?">{{ old('body', $post->body) }}</textarea>
                @error('body')<p class="text-sm text-error" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="space-y-1.5">
                <label for="visibility" class="text-sm font-medium text-soft">Who can see this?</label>
                <select id="visibility" name="visibility" class="h-11 w-full rounded-xl border border-line bg-elevated px-3 text-sm text-ink focus:border-accent focus:outline-none sm:w-64">
                    <option value="public" @selected(old('visibility', $post->visibility->value) === 'public')>🌍 Public</option>
                    <option value="friends" @selected(old('visibility', $post->visibility->value) === 'friends')>👥 Friends only</option>
                </select>
                @error('visibility')<p class="text-sm text-error" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="space-y-3">
                <p class="text-sm font-medium text-soft">Photo</p>
                @if ($image)
                    <img src="{{ $image }}" alt="Current photo" class="max-h-72 w-full rounded-xl border border-line object-cover">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-soft"><input type="checkbox" name="remove_image" value="1" class="h-4 w-4 rounded border-line bg-elevated accent-[var(--primary)]"> Remove this photo</label>
                @endif
                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="block w-full text-sm text-soft file:mr-4 file:rounded-full file:border-0 file:bg-brand file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-brand-hover">
                <p class="text-xs text-mute">{{ $image ? 'Choose a file to replace the current photo.' : 'JPG, PNG, GIF or WebP, up to 4 MB.' }}</p>
                @error('image')<p class="text-sm text-error" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="flex justify-end gap-2 border-t border-line pt-5">
                <x-button :href="route('posts.show', $post)" variant="ghost">Cancel</x-button>
                <x-button type="submit">Save changes</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
