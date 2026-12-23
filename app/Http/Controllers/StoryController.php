<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'story' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:150'],
        ]);
        $now = now();
        // Private disk: the file is only served through image(), which checks access.
        Story::create([
            'user_id' => $request->user()->id,
            'media_path' => $request->file('story')->store('stories', 'local'),
            'caption' => $data['caption'] ?? null,
            'created_at' => $now,
            'expires_at' => $now->copy()->addDay(),
        ]);

        return back();
    }

    public function image(Request $request, Story $story)
    {
        $this->check($request, $story);

        return str_starts_with($story->media_path, 'stories/')
            ? Storage::disk('local')->response($story->media_path)
            : redirect(asset($story->media_path));
    }

    /** Records one view per user; only the author gets the viewer list back. */
    public function view(Request $request, Story $story)
    {
        $this->check($request, $story);
        if ($story->user_id !== $request->user()->id) {
            $story->viewers()->syncWithoutDetaching([$request->user()->id => ['viewed_at' => now()]]);
        }
        // syncWithoutDetaching refreshes viewed_at on repeat views.
        return response()->json($story->user_id === $request->user()->id
            ? ['viewers' => $story->viewers()->pluck('name')]
            : []);
    }

    private function check(Request $request, Story $story): void
    {
        abort_unless(Story::active()->visibleTo($request->user())->whereKey($story->id)->exists(), 404);
    }
}
