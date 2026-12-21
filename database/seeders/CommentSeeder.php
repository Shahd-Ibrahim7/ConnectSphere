<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Support\Carbon;

/**
 * ~500 comments (about 1 in 5 is a reply to another comment on the same post) and ~300 comment likes.
 * Commenters are always people who can actually see the post.
 */
class CommentSeeder extends BaseSeeder
{
    public function run(): void
    {
        $c = $this->content();
        $groupMap = self::groupMap();
        $now = self::now();
        $buckets = [0, 1, 2, 3, 4, 6, 8, 10];
        $weights = [24, 30, 18, 10, 8, 6, 3, 1];

        foreach (Post::query()->orderBy('id')->get() as $post) {
            $audience = self::audience($post, $groupMap);
            if (! $audience) {
                continue;
            }
            $n = min(count($audience) * 2, self::weighted($buckets, $weights));
            $category = $this->guessCategory($post->body);
            $topLevel = [];

            for ($i = 0; $i < $n; $i++) {
                $isReply = $topLevel && self::chance(0.22);
                $parent = $isReply ? self::pick($topLevel) : null;
                // the post author often answers replies in their own thread
                $author = $isReply && self::chance(0.5) ? $post->user_id : self::drawAudience($audience, 1)[0];
                if ($parent && $author === $parent->user_id) {
                    $author = $post->user_id === $author ? self::drawAudience($audience, 1)[0] : $post->user_id;
                }

                $created = self::after($parent ? Carbon::parse($parent->created_at) : Carbon::parse($post->created_at), $parent ? 90 : 420);
                $body = $isReply ? self::pick($c['replies']) : (self::chance(0.55) ? self::pick($c['comments_by_category'][$category]) : self::pick($c['comments_general']));

                $comment = Comment::factory()->create([
                    'post_id' => $post->id, 'user_id' => $author, 'parent_id' => $parent?->id, 'body' => $body,
                    'created_at' => $created, 'updated_at' => $created,
                ]);
                if (! $isReply) {
                    $topLevel[] = $comment;
                }
                $this->likes($comment, $audience);
            }
        }

        $this->demoComments($groupMap);
    }

    private function likes(Comment $comment, array $audience): void
    {
        if (! self::chance(0.45)) {
            return;
        }
        $likers = self::drawAudience(array_diff_key($audience, [$comment->user_id => 1]), mt_rand(1, 4));
        $rows = [];
        foreach ($likers as $uid) {
            $rows[$uid] = ['created_at' => self::after(Carbon::parse($comment->created_at), 120)];
        }
        if ($rows) {
            $comment->likedBy()->attach($rows);
        }
    }

    /** Guarantees the demo user's moodboard post has the two comments that the notification demo refers to. */
    private function demoComments(array $groupMap): void
    {
        $post = Post::query()->where('user_id', self::id('yasmin'))->where('body', 'like', 'Moodboard for the new ConnectSphere%')->first();
        foreach ([['dina', 'Love this layout!'], ['hana', '@yasmin.adel the palette is gorgeous. Can you share the color tokens?']] as [$key, $text]) {
            $t = self::after(Carbon::parse($post->created_at), 60);
            Comment::factory()->create(['post_id' => $post->id, 'user_id' => self::id($key), 'parent_id' => null, 'body' => $text, 'created_at' => $t, 'updated_at' => $t]);
        }
    }

    private function guessCategory(?string $body): string
    {
        $body = strtolower($body ?? '');
        foreach (['tech' => ['laravel', 'code', 'ctf', 'password', 'database', 'tailwind', 'deploy', 'bug'], 'travel' => ['trip', 'siwa', 'sinai', 'luxor', 'dahab', 'desert', 'sea'],
            'photos' => ['shot', 'light', 'camera', 'sunset', 'golden'], 'food' => ['recipe', 'koshari', 'falafel', 'mango', 'baked'], 'books' => ['book', 'novel', 'reading', 'library'],
            'fitness' => ['run', 'workout', 'yoga', 'swim']] as $cat => $words) {
            foreach ($words as $w) {
                if (str_contains($body, $w)) {
                    return $cat;
                }
            }
        }

        return 'life';
    }
}
