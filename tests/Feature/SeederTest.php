<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\File;

class SeederTest extends ForumTestCase
{
    public function test_the_demo_content_can_be_added_once_and_removed(): void
    {
        $photosBefore = count(File::files($this->publicPath . '/storage/images/products'));

        $this->seed();
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(6, Category::count());
        $this->assertSame(1 + 12, Discussion::count());
        $this->get('/')->assertOk()->assertSee('Photo of the week');
        Discussion::approved()->get()->each(fn ($discussion) => $this->get($this->show($discussion))->assertOk());

        $this->artisan('forum:remove-demo')->assertSuccessful();

        $this->assertSame([1, 0, 4], [Discussion::count(), Comment::count(), User::count()]);
        $this->assertCount($photosBefore, File::files($this->publicPath . '/storage/images/products'));
        $this->assertNotNull($this->discussion->fresh());
    }

    public function test_categories_come_before_discussions_in_a_new_database(): void
    {
        $names = array_map('basename', glob(database_path('migrations/*.php')));
        $position = fn ($table) => array_key_first(array_filter($names, fn ($name) => str_contains($name, "create_{$table}_table")));

        $this->assertLessThan($position('discussions'), $position('categories'));
        $this->assertLessThan($position('comments'), $position('discussions'));
    }
}
