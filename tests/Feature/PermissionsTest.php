<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $otherUser;
    private User $admin;
    private Discussion $discussion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->author = User::factory()->create(['role_id' => 1]);
        $this->otherUser = User::factory()->create(['role_id' => 1]);
        $this->admin = User::factory()->create(['role_id' => 2]);

        $category = Category::forceCreate(['title' => 'General']);

        $this->discussion = Discussion::forceCreate([
            'title' => 'Original title',
            'photo' => 'permissions-test-missing.png',
            'desc' => 'Original description',
            'user_id' => $this->author->id,
            'category_id' => $category->id,
            'approved' => 0,
        ]);
    }

    private function updateData(): array
    {
        return [
            'title' => 'New title',
            'desc' => 'New description',
            'category_id' => $this->discussion->category_id,
            'keep_photo' => 1,
        ];
    }

    private function createComment(): Comment
    {
        return Comment::forceCreate([
            'comment' => 'A comment',
            'discussion_id' => $this->discussion->id,
            'user_id' => $this->author->id,
        ]);
    }

    public function test_only_admins_can_approve_discussions(): void
    {
        $url = route('discussions.approve', ['id' => $this->discussion->id]);

        $this->post($url)->assertRedirect(route('login'));
        $this->actingAs($this->otherUser)->post($url)->assertForbidden();
        $this->actingAs($this->author)->post($url)->assertForbidden();
        $this->assertEquals(0, $this->discussion->fresh()->approved);

        $this->actingAs($this->admin)->post($url)->assertRedirect();
        $this->assertEquals(1, $this->discussion->fresh()->approved);
    }

    public function test_other_users_cannot_edit_or_update_a_discussion(): void
    {
        $this->actingAs($this->otherUser);

        $this->get(route('discussions.edit', ['id' => $this->discussion->id]))->assertForbidden();
        $this->post(route('discussions.update', ['id' => $this->discussion->id]), $this->updateData())
            ->assertForbidden();

        $this->assertSame('Original title', $this->discussion->fresh()->title);
    }

    public function test_authors_and_admins_can_edit_and_update_a_discussion(): void
    {
        foreach ([$this->author, $this->admin] as $user) {
            $this->discussion->update(['title' => 'Original title']);
            $this->actingAs($user);

            $this->get(route('discussions.edit', ['id' => $this->discussion->id]))->assertOk();
            $this->post(route('discussions.update', ['id' => $this->discussion->id]), $this->updateData())
                ->assertRedirect(route('home'));

            $this->assertSame('New title', $this->discussion->fresh()->title);
        }
    }

    public function test_other_users_cannot_delete_a_discussion(): void
    {
        $this->actingAs($this->otherUser)
            ->delete(route('discussions.delete', ['id' => $this->discussion->id]))
            ->assertForbidden();

        $this->assertNotNull($this->discussion->fresh());
    }

    public function test_authors_can_delete_their_discussion(): void
    {
        $this->actingAs($this->author)
            ->delete(route('discussions.delete', ['id' => $this->discussion->id]))
            ->assertRedirect();

        $this->assertNull($this->discussion->fresh());
    }

    public function test_admins_can_delete_any_discussion(): void
    {
        $this->actingAs($this->admin)
            ->delete(route('discussions.delete', ['id' => $this->discussion->id]))
            ->assertRedirect();

        $this->assertNull($this->discussion->fresh());
    }

    public function test_other_users_cannot_delete_a_comment(): void
    {
        $comment = $this->createComment();

        $this->actingAs($this->otherUser)
            ->delete(route('delete.comment', ['id' => $comment->id]))
            ->assertForbidden();

        $this->assertNotNull($comment->fresh());
    }

    public function test_authors_and_admins_can_delete_a_comment(): void
    {
        foreach ([$this->author, $this->admin] as $user) {
            $comment = $this->createComment();

            $this->actingAs($user)
                ->delete(route('delete.comment', ['id' => $comment->id]))
                ->assertRedirect();

            $this->assertNull($comment->fresh());
        }
    }
}
