<?php

namespace Database\Seeders;

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * 40 conversations (34 direct between accepted friends + 6 group chats) and ~300 messages.
 * The 5 direct chats of the demo user mirror the Phase 1 Messages page.
 */
class ConversationSeeder extends BaseSeeder
{
    private array $usedPairs = [];

    public function run(): void
    {
        $c = $this->content();
        $now = self::now();
        $me = User::query()->find(self::id('yasmin'));

        // ---- scripted chats for the demo user (last message N minutes ago; unread count for yasmin) ----
        $ends = ['sarah' => [2, 2], 'dina' => [60, 1], 'ali' => [180, 0], 'rana' => [60 * 24, 0], 'omar' => [60 * 24 * 3, 0]];
        foreach ($c['yasmin_chats'] as [$key, $script]) {
            $other = User::query()->find(self::id($key));
            $this->usedPairs[Conversation::directKey($me, $other)] = true;
            [$minutesAgo, $unread] = $ends[$key];
            // timestamps are built backwards from the last message so nothing ends up in the future
            $times = [count($script) - 1 => $now->copy()->subMinutes($minutesAgo)];
            for ($i = count($script) - 2; $i >= 0; $i--) {
                $times[$i] = $times[$i + 1]->copy()->subMinutes(mt_rand(1, 25));
            }
            ksort($times);
            $conversation = $this->openDirect($me, $other, $times[0]->copy()->subMinutes(3));
            foreach ($script as $i => [$who, $text]) {
                $this->message($conversation, $who === 'me' ? $me : $other, $text, $times[$i]);
            }
            $this->finish($conversation, $times, $me->id, $unread);
        }

        // ---- other direct chats between accepted friends ----
        $friends = self::friendMap();
        $pairs = [];
        foreach ($friends as $a => $list) {
            foreach ($list as $b) {
                if ($a < $b && $a !== $me->id && $b !== $me->id) {
                    $pairs[] = [$a, $b];
                }
            }
        }
        shuffle($pairs);
        $direct = 5;
        foreach ($pairs as [$a, $b]) {
            if ($direct >= 34) {
                break;
            }
            $key = Conversation::directKey($a, $b);
            if (isset($this->usedPairs[$key])) {
                continue;
            }
            $this->usedPairs[$key] = true;
            $direct++;
            $ua = User::query()->find($a);
            $ub = User::query()->find($b);
            $start = self::between($now->copy()->subDays(45), $now->copy()->subHours(6));
            $conversation = $this->openDirect($ua, $ub, $start->copy()->subMinutes(2));
            $count = mt_rand(5, 11);
            $times = [];
            $senderIsA = self::chance(0.5);
            for ($i = 0; $i < $count; $i++) {
                $times[$i] = $i === 0 ? $start : $this->capped($times[$i - 1]->copy()->addMinutes(mt_rand(1, 180)));
                $text = $i === 0 ? self::pick($c['chat_openers']) : (($i === $count - 1 && self::chance(0.5)) ? self::pick($c['chat_closers']) : self::pick($c['chat_lines']));
                $this->message($conversation, $senderIsA ? $ua : $ub, $text, $times[$i]);
                $senderIsA = self::chance(0.8) ? ! $senderIsA : $senderIsA; // mostly alternating, sometimes double messages
            }
            $this->finish($conversation, $times, null, 0);
        }

        // ---- group chats ----
        foreach ($c['group_chat_titles'] as $n => $title) {
            $seedUser = $n === 0 ? $me->id : self::pick(array_keys(array_filter($friends, fn ($list) => count($list) >= 3)));
            $members = array_merge([$seedUser], self::sample($friends[$seedUser] ?? [], mt_rand(2, 4)));
            if ($n === 0) { // "Weekend Plans" includes yasmin with her friends
                $members = array_merge([$me->id], array_map(fn ($k) => self::id($k), ['sarah', 'omar', 'nour']));
            }
            $start = self::between($now->copy()->subDays(30), $now->copy()->subHours(4));
            $conversation = Conversation::factory()->group($title)->create([
                'created_by' => $members[0], 'created_at' => $start->copy()->subMinutes(5), 'updated_at' => $start,
            ]);
            $conversation->users()->attach(array_fill_keys($members, ['joined_at' => $start->copy()->subMinutes(5)]));
            $count = mt_rand(8, 14);
            $times = [];
            for ($i = 0; $i < $count; $i++) {
                $times[$i] = $i === 0 ? $start : $this->capped($times[$i - 1]->copy()->addMinutes(mt_rand(1, 90)));
                $this->message($conversation, User::query()->find(self::pick($members)), self::pick($c['group_chat_lines']), $times[$i]);
            }
            $this->finish($conversation, $times, null, 0);
        }
    }

    /** Chats never contain messages from the future. */
    private function capped(Carbon $t): Carbon
    {
        $limit = self::now()->copy()->subMinute();

        return $t->greaterThan($limit) ? $limit : $t;
    }

    private function openDirect(User $a, User $b, Carbon $created): Conversation
    {
        $conversation = Conversation::factory()->create([
            'direct_key' => Conversation::directKey($a, $b), 'created_by' => $a->id, 'created_at' => $created, 'updated_at' => $created,
        ]); // the factory attaches both participants
        $conversation->participants()->update(['joined_at' => $created]);

        return $conversation;
    }

    private function message(Conversation $conversation, User $sender, string $body, Carbon $at): void
    {
        Message::factory()->create(['conversation_id' => $conversation->id, 'sender_id' => $sender->id, 'body' => $body, 'created_at' => $at, 'updated_at' => $at]);
    }

    /**
     * Sets conversation.updated_at and each participant's last_read_at. $unreadForUser = how many of the
     * newest messages that user has not read yet; everybody else is mostly up to date.
     */
    private function finish(Conversation $conversation, array $times, ?int $userId, int $unread): void
    {
        $last = end($times);
        $conversation->forceFill(['updated_at' => $last])->saveQuietly();
        foreach ($conversation->participants as $p) {
            if ($p->user_id === $userId && $unread > 0) {
                $readUntil = $times[max(0, count($times) - 1 - $unread)]->copy()->subSecond();
            } else {
                $readUntil = self::chance(0.75) ? $last->copy()->addMinutes(mt_rand(1, 30)) : $times[max(0, count($times) - 1 - mt_rand(1, 2))];
            }
            $p->forceFill(['last_read_at' => $readUntil->greaterThan(self::now()) ? self::now() : $readUntil])->save();
        }
    }
}
