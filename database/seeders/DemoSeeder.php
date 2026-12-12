<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Members, discussions and comments to try the forum with. They can be removed
 * again with "php artisan forum:remove-demo".
 */
class DemoSeeder extends Seeder
{
    public const EMAIL_DOMAIN = '@demo.example';

    /** @var array<string, User> */
    private array $members = [];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('The demo accounts have a known password, so they are not added in production.');

            return;
        }

        if (User::where('email', 'like', '%' . self::EMAIL_DOMAIN)->exists()) {
            $this->command?->warn('The demo content is already there.');

            return;
        }

        $this->call(CategorySeeder::class);

        $bios = [
            'Ana' => 'Takes the tram everywhere and photographs what she sees on the way.',
            'Marko' => 'Fixes old cars at the weekend. Most of them run afterwards.',
            'Elena' => 'Five-a-side on Thursdays, markets on Saturdays.',
            'Ivo' => 'Collects cameras nobody makes film for anymore.',
        ];
        foreach ($bios as $name => $bio) {
            $this->members[$name] = User::forceCreate([
                'name' => $name,
                'email' => strtolower($name) . self::EMAIL_DOMAIN,
                'password' => Hash::make('password'),
                'bio' => $bio,
                'role_id' => 1,
                'created_at' => now()->subMonths(3),
            ]);
        }

        // Oldest first. Comments: who, what, spot on the photo, likes, replies.
        $this->discussion('Ivo', 'Movies', 'cinema', 'Front row or back row?', 'I always end up in the front because I book too late. Where do you sit, and does it change with the film?', 13, ['Ana'], [
            ['Elena', 'Back row. Nobody kicks your seat.', null, ['Ana', 'Ivo'], [['Ivo', 'That is a better reason than the view.']]],
            ['Marko', 'This one, right in the middle.', [52, 62], ['Elena']],
        ]);
        $this->discussion('Elena', 'Sports', 'evening-pitch', 'Best time of day for a kickabout?', 'We get the pitch after nine, under the lights. The ball disappears in every dark corner. Do we switch to mornings or buy a brighter ball?', 11, ['Marko', 'Ivo'], [
            ['Marko', 'Orange ball. We had the same problem.', null, ['Elena', 'Ana'], [['Elena', 'Ordered one. I will report back.']], true],
            ['Ivo', 'Is that light broken or just turned away?', [80, 27], []],
        ]);
        $this->discussion('Ana', 'General', 'dog-in-snow', 'Where do you go when you need silence?', 'I walked out on a frozen lake last winter and could hear the dog breathing from fifty meters away. I would like more places like that, closer to a tram stop.', 10, ['Elena'], [
            ['Ivo', 'The reading room of the old library, upstairs.', null, ['Ana']],
        ]);
        $this->discussion('Marko', 'Entertainment', 'guitar', 'How did you learn your first song?', 'Teacher, video or by ear? I am three weeks in and my fingers hurt.', 9, ['Ana', 'Ivo'], [
            ['Ana', 'By ear, very slowly. Half an hour a day was better than four on Sunday.', null, ['Marko', 'Elena', 'Ivo'], [['Marko', 'Half an hour I can do.']], true],
            ['Ivo', 'Your thumb looks tense in this picture. Let it drop behind the neck.', [73, 46], ['Marko']],
        ]);
        $this->discussion('Ivo', 'Entertainment', 'skateboard', 'Is thirty too late to learn to skate?', 'The board has been leaning against my wall for two years. Talk me into it, or out of it.', 7, ['Elena', 'Marko', 'Ana'], [
            ['Elena', 'I started at 34. Buy wrist guards first.', null, ['Ivo', 'Ana'], [['Ivo', 'Wrist guards are in the basket.'], ['Ana', 'We want photos.']], true],
        ]);
        $this->discussion('Marko', 'Cars', 'blue-car', 'Restore it or leave the rust?', 'It starts, it stops and it smells of petrol. My neighbour says repaint, I say no. What would you do with a car like this?', 6, ['Ivo', 'Elena'], [
            ['Ivo', 'Leave the paint, but save the badge before it falls off.', [27, 83], ['Marko', 'Ana']],
            ['Ana', 'What year is it? The headlight looks older than the rest.', [64, 57], [], [['Marko', '1968. The headlight is from 1965, good eye.']]],
        ]);
        $this->discussion('Elena', 'General', 'market', 'What do you cook when tomatoes are cheap?', "I came home with five kilos. Send me something that isn't sauce.", 5, ['Ana', 'Marko', 'Ivo'], [
            ['Ana', 'These small ones: halve them, salt, two hours in a low oven. They keep for a week.', [44, 88], ['Elena', 'Ivo', 'Marko'], [['Elena', 'Doing this tonight.']], true],
            ['Marko', 'Are those aubergines at the back? Then you have half a moussaka already.', [83, 34], ['Elena']],
            ['Ivo', 'Cold soup. Bread, garlic, oil, blender, done.', null, []],
        ]);
        $this->discussion('Ana', 'General', 'dog-in-grass', 'How do I get a shy dog to trust me?', 'She moved in a week ago and sleeps at the far end of the garden. She takes food when I am gone, never from my hand.', 4, ['Elena', 'Ivo'], [
            ['Elena', 'Sit down with a book, ignore her and drop a treat now and then. Let her come to you.', null, ['Ana', 'Ivo', 'Marko'], [], true],
            ['Ivo', 'That ear is already pointing at you. She is curious.', [52, 22], ['Ana']],
        ]);
        $this->discussion('Ivo', 'Movies', 'camcorder', 'Does anyone still shoot on tape?', "I found my dad's camcorder and it works. Where do I get cassettes, and how do I get the old ones onto a computer?", 3, ['Ana'], [
            ['Marko', 'Is there a small round socket near here? Then a cheap USB adapter is enough for the copying.', [68, 45], ['Ivo']],
        ]);
        $this->discussion('Elena', 'Sports', 'basketball-hoop', 'One on one or full court?', 'There are only four of us most evenings. Which game stays fun for longer?', 2, ['Marko'], []);
        $this->discussion('Marko', 'Cars', 'yellow-car', 'Would you drive a car older than you?', 'Saw this one on holiday. It is older than my parents and still works as a taxi. Would you drive one every day, or only on Sundays?', 1, ['Ana', 'Elena', 'Ivo'], [
            ['Ivo', 'Those hubcaps are not original, but I like them.', [15.5, 79], ['Marko']],
            ['Ana', 'I would, if he comes along to repair it.', [91.5, 39], ['Marko', 'Elena', 'Ivo'], [['Marko', 'He told me he has not opened the engine this year.']]],
            ['Elena', 'Only on Sundays. I want seat belts for the other six days.', null, ['Ana']],
        ]);
        $this->discussion('Ana', 'Politics', 'corgi', 'Should dogs be allowed in every café?', 'Mine sits under the table and bothers nobody. The place on my street still says no. Tell me where you stand, and whether you own a dog.', 0, [], [], false);
    }

    /**
     * @param  array<int, string>  $likes
     * @param  array<int, array<int, mixed>>  $comments
     */
    private function discussion(string $author, string $category, string $photo, string $title, string $text, int $daysAgo, array $likes, array $comments, bool $approved = true): void
    {
        $name = Str::random(40) . '.jpg';
        $folder = public_path('storage/images/products');
        File::ensureDirectoryExists($folder);
        File::copy(database_path("demo/photos/$photo.jpg"), "$folder/$name");

        $time = now()->subDays($daysAgo)->subMinutes(37);
        $discussion = Discussion::forceCreate([
            'title' => $title,
            'desc' => $text,
            'photo' => $name,
            'user_id' => $this->members[$author]->id,
            'category_id' => Category::where('title', $category)->value('id'),
            'approved' => $approved,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
        $this->like($discussion, $likes);

        foreach ($comments as $entry) {
            [$who, $words, $spot, $commentLikes] = $entry;
            $comment = $this->comment($discussion, $who, $words, $time = $time->copy()->addMinutes(9), $spot);
            $this->like($comment, $commentLikes);

            foreach ($entry[4] ?? [] as [$replier, $reply]) {
                $this->comment($discussion, $replier, $reply, $time = $time->copy()->addMinutes(4), null, $comment->id);
            }

            if ($entry[5] ?? false) {
                $discussion->forceFill(['best_comment_id' => $comment->id])->saveQuietly();
            }
        }
    }

    private function comment(Discussion $discussion, string $who, string $words, $time, ?array $spot, ?int $parent = null): Comment
    {
        return Comment::forceCreate([
            'discussion_id' => $discussion->id,
            'user_id' => $this->members[$who]->id,
            'comment' => $words,
            'parent_id' => $parent,
            'spot_x' => $spot[0] ?? null,
            'spot_y' => $spot[1] ?? null,
            'created_at' => $time,
            'updated_at' => $time,
        ]);
    }

    private function like(Discussion|Comment $item, array $names): void
    {
        foreach ($names as $name) {
            $item->toggleLike($this->members[$name]);
        }
    }
}
