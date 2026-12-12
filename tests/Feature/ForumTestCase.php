<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * An approved discussion by $author, two other members and an admin.
 */
abstract class ForumTestCase extends TestCase
{
    use RefreshDatabase;

    protected string $publicPath;
    protected User $author;
    protected User $member;
    protected User $other;
    protected User $admin;
    protected Category $category;
    protected Discussion $discussion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Uploads go to a temporary folder, never to the real one.
        $this->publicPath = sys_get_temp_dir() . '/yapyard-test-' . uniqid();
        File::makeDirectory($this->publicPath . '/storage/images/products', 0755, true);
        $this->app->usePublicPath($this->publicPath);

        $this->author = User::factory()->create(['name' => 'Aneta', 'role_id' => 1]);
        $this->member = User::factory()->create(['name' => 'Boris', 'role_id' => 1]);
        $this->other = User::factory()->create(['name' => 'Ceca', 'role_id' => 1]);
        $this->admin = User::factory()->create(['name' => 'Dimitar', 'role_id' => 2]);
        $this->category = Category::create(['title' => 'General']);
        $this->discussion = $this->createDiscussion();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    protected function createDiscussion(array $changes = []): Discussion
    {
        $photo = uniqid() . '.jpg';
        File::put($this->photoPath($photo), 'a photo');

        return Discussion::forceCreate($changes + [
            'title' => 'A topic',
            'photo' => $photo,
            'desc' => 'Description',
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'approved' => 1,
        ]);
    }

    protected function comment(User $user, array $changes = []): Comment
    {
        return Comment::create($changes + [
            'comment' => "Comment by {$user->name}",
            'discussion_id' => $this->discussion->id,
            'user_id' => $user->id,
        ]);
    }

    protected function photoPath(string $name): string
    {
        return $this->publicPath . '/storage/images/products/' . $name;
    }

    protected function show(?Discussion $discussion = null): string
    {
        return route('discussions.show', ['id' => ($discussion ?? $this->discussion)->id]);
    }

    protected function postComment(User $user, array $data)
    {
        return $this->actingAs($user)->post(route('post.comment', ['id' => $this->discussion->id]), $data + ['comment' => 'Hello']);
    }
}
