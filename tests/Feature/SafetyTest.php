<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SafetyTest extends TestCase
{
    use RefreshDatabase;

    private string $publicPath;
    private User $author;
    private User $otherUser;
    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Uploads go to a temporary folder, never to the real one.
        $this->publicPath = sys_get_temp_dir() . '/yapyard-test-' . uniqid();
        File::makeDirectory($this->publicPath . '/storage/images/products', 0755, true);
        $this->app->usePublicPath($this->publicPath);

        $this->author = User::factory()->create(['role_id' => 1]);
        $this->otherUser = User::factory()->create(['role_id' => 1]);
        $this->admin = User::factory()->create(['role_id' => 2]);
        $this->category = Category::forceCreate(['title' => 'General']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    private function photoPath(string $name): string
    {
        return $this->publicPath . '/storage/images/products/' . $name;
    }

    private function storedPhotos(): array
    {
        return array_map(fn ($file) => $file->getFilename(), File::files($this->publicPath . '/storage/images/products'));
    }

    private function createDiscussion(int $approved = 1): Discussion
    {
        File::put($this->photoPath('old.jpg'), 'old photo');

        return Discussion::forceCreate([
            'title' => 'A topic',
            'photo' => 'old.jpg',
            'desc' => 'Description',
            'user_id' => $this->author->id,
            'category_id' => $this->category->id,
            'approved' => $approved,
        ]);
    }

    private function formData(array $changes = []): array
    {
        return array_merge([
            'title' => 'New topic',
            'desc' => 'Description',
            'category_id' => $this->category->id,
        ], $changes);
    }

    // Photos

    public function test_a_real_photo_is_accepted_under_a_generated_name(): void
    {
        $this->actingAs($this->author)
            ->post(route('discussions.store'), $this->formData(['photo' => UploadedFile::fake()->image('../my photo.png')]))
            ->assertRedirect(route('home'))
            ->assertSessionHasNoErrors();

        $photo = Discussion::sole()->photo;
        $this->assertMatchesRegularExpression('/^\w{40}\.png$/', $photo);
        $this->assertFileExists($this->photoPath($photo));
    }

    public function test_files_that_are_not_photos_are_rejected(): void
    {
        $files = [
            UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('shell.jpg', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>'),
            UploadedFile::fake()->createWithContent('drawing.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ];

        foreach ($files as $file) {
            // Send the name's own type, as a browser would, so only the real contents can give it away.
            $this->actingAs($this->author)
                ->post(route('discussions.store'), $this->formData([
                    'photo' => new UploadedFile($file->getPathname(), $file->getClientOriginalName(), 'image/jpeg', null, true),
                ]))
                ->assertSessionHasErrors('photo');
        }

        $this->assertSame(0, Discussion::count());
        $this->assertSame([], $this->storedPhotos());
    }

    public function test_a_misleading_file_name_never_decides_how_a_photo_is_stored(): void
    {
        $this->actingAs($this->author);
        $image = UploadedFile::fake()->image('photo.gif');
        $named = fn (string $name) => new UploadedFile($image->getPathname(), $name, 'image/gif', null, true);

        $this->post(route('discussions.store'), $this->formData(['photo' => $named('photo.phtml')]))->assertSessionHasErrors('photo');
        $this->assertSame([], $this->storedPhotos());

        $this->post(route('discussions.store'), $this->formData(['photo' => $named('photo.html')]))->assertSessionHasNoErrors();
        $this->assertCount(1, $this->storedPhotos());
        $this->assertStringEndsWith('.gif', $this->storedPhotos()[0]);
    }

    public function test_photos_over_the_limit_are_rejected(): void
    {
        $this->actingAs($this->author)
            ->post(route('discussions.store'), $this->formData(['photo' => UploadedFile::fake()->image('big.jpg')->size(6000)]))
            ->assertSessionHasErrors('photo');
    }

    public function test_editing_can_keep_or_replace_the_photo(): void
    {
        $discussion = $this->createDiscussion();
        $url = route('discussions.update', ['id' => $discussion->id]);
        $this->actingAs($this->author);

        $this->post($url, $this->formData())->assertSessionHasErrors('photo');
        $this->post($url, $this->formData(['photo' => UploadedFile::fake()->createWithContent('a.php', '<?php')]))
            ->assertSessionHasErrors('photo');
        $this->assertSame(['old.jpg'], $this->storedPhotos());

        $this->post($url, $this->formData(['keep_photo' => 1]))->assertRedirect(route('home'));
        $this->assertSame('old.jpg', $discussion->fresh()->photo);
        $this->assertSame(['old.jpg'], $this->storedPhotos());

        $this->post($url, $this->formData(['photo' => UploadedFile::fake()->image('new.png')]))->assertRedirect(route('home'));
        $this->assertNotSame('old.jpg', $discussion->fresh()->photo);
        $this->assertSame([$discussion->fresh()->photo], $this->storedPhotos());
    }

    // Unapproved discussions

    public function test_only_the_author_and_admins_can_open_an_unapproved_discussion(): void
    {
        $url = route('discussions.show', ['id' => $this->createDiscussion(0)->id]);

        $this->get($url)->assertNotFound();
        $this->actingAs($this->otherUser)->get($url)->assertNotFound();
        $this->actingAs($this->author)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }

    public function test_everyone_can_open_an_approved_discussion(): void
    {
        $url = route('discussions.show', ['id' => $this->createDiscussion()->id]);

        $this->get($url)->assertOk();
        $this->actingAs($this->otherUser)->get($url)->assertOk();
        $this->get(route('discussions.show', ['id' => 999]))->assertNotFound();
    }

    // Comments

    public function test_others_cannot_comment_on_an_unapproved_discussion(): void
    {
        $url = route('post.comment', ['id' => $this->createDiscussion(0)->id]);

        $this->actingAs($this->otherUser)->post($url, ['comment' => 'Hi'])->assertNotFound();
        $this->assertSame(0, Comment::count());
    }

    public function test_empty_and_too_long_comments_are_rejected(): void
    {
        $url = route('post.comment', ['id' => $this->createDiscussion()->id]);
        $this->actingAs($this->otherUser);

        $this->post($url)->assertSessionHasErrors('comment');
        $this->post($url, ['comment' => '   '])->assertSessionHasErrors('comment');
        $this->post($url, ['comment' => str_repeat('a', 2001)])->assertSessionHasErrors('comment');
        $this->assertSame(0, Comment::count());

        $this->post($url, ['comment' => 'A real comment'])->assertSessionHasNoErrors();
        $this->assertSame(1, Comment::count());
    }

    public function test_comments_are_rate_limited_per_user(): void
    {
        $url = route('post.comment', ['id' => $this->createDiscussion()->id]);

        for ($i = 0; $i < 7; $i++) {
            $response = $this->actingAs($this->otherUser)->post($url, ['comment' => "Comment $i"]);
        }

        $response->assertSessionHasErrors('comment');
        $this->assertSame(5, Comment::count());

        $this->actingAs($this->author)->post($url, ['comment' => 'From someone else']);
        $this->assertSame(6, Comment::count());
    }

    // Deleting and approving

    public function test_opening_a_link_never_deletes_or_approves(): void
    {
        $discussion = $this->createDiscussion(0);
        $comment = Comment::forceCreate(['comment' => 'Hi', 'discussion_id' => $discussion->id, 'user_id' => $this->author->id]);
        $this->actingAs($this->admin);

        $this->get("/discussions/{$discussion->id}/delete");
        $this->get("/discussions/{$discussion->id}/approve");
        $this->get("/comments/delete/{$comment->id}");
        $this->get("/comments/{$comment->id}");

        $this->assertEquals(0, $discussion->fresh()->approved);
        $this->assertNotNull($comment->fresh());
    }

    public function test_a_discussion_with_comments_can_be_deleted(): void
    {
        $discussion = $this->createDiscussion();
        Comment::forceCreate(['comment' => 'Hi', 'discussion_id' => $discussion->id, 'user_id' => $this->otherUser->id]);

        $this->actingAs($this->author)
            ->delete(route('discussions.delete', ['id' => $discussion->id]))
            ->assertRedirect(route('home'));

        $this->assertNull($discussion->fresh());
        $this->assertSame(0, Comment::count());
        $this->assertSame([], $this->storedPhotos());
    }
}
