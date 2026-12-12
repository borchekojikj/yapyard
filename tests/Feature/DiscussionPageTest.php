<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Notifications\ForumActivity;
use Illuminate\Http\UploadedFile;

class DiscussionPageTest extends ForumTestCase
{
    private function kinds($user): array
    {
        return $user->notifications()->get()->pluck('data.kind')->all();
    }

    // Spots

    public function test_a_comment_can_be_pinned_to_a_spot_on_the_photo(): void
    {
        $this->postComment($this->member, ['comment' => 'What is this?', 'spot_x' => '25.5', 'spot_y' => '80'])->assertSessionHasNoErrors();

        $comment = Comment::sole();
        $this->assertSame([25.5, 80.0], [$comment->spot_x, $comment->spot_y]);

        auth()->logout();
        $this->get($this->show())->assertOk()
            ->assertSee('left: 25.5%; top: 80%', false)
            ->assertSee('Spot 1, Boris: What is this?')
            ->assertSee('Show on the photo');
    }

    public function test_a_spot_must_lie_on_the_photo(): void
    {
        foreach ([['101', '5'], ['-1', '5'], ['x', '5'], ['5', '']] as [$x, $y]) {
            $this->postComment($this->member, ['spot_x' => $x, 'spot_y' => $y])->assertSessionHasErrors();
        }

        $this->assertSame(0, Comment::count());
    }

    public function test_a_new_photo_removes_the_spots_but_keeps_the_comments(): void
    {
        $comment = $this->comment($this->member, ['spot_x' => 10, 'spot_y' => 10]);

        $this->actingAs($this->author)->post(route('discussions.update', ['id' => $this->discussion->id]), [
            'title' => 'A topic', 'desc' => 'Description', 'category_id' => $this->category->id,
            'photo' => UploadedFile::fake()->image('new.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertFalse($comment->fresh()->hasSpot());
    }

    // Replies

    public function test_replies_stay_in_one_thread(): void
    {
        $comment = $this->comment($this->member);

        $this->postComment($this->other, ['comment' => 'First reply', 'parent_id' => $comment->id, 'spot_x' => 5, 'spot_y' => 5]);
        $reply = Comment::latest('id')->first();
        $this->assertSame($comment->id, $reply->parent_id);
        $this->assertFalse($reply->hasSpot());

        $this->postComment($this->member, ['comment' => 'Reply to the reply', 'parent_id' => $reply->id]);
        $this->assertSame($comment->id, Comment::latest('id')->first()->parent_id);

        $this->get($this->show())->assertOk()->assertSeeInOrder(['Comment by Boris', 'First reply', 'Reply to the reply']);
    }

    public function test_a_reply_needs_a_comment_in_the_same_discussion(): void
    {
        $elsewhere = $this->comment($this->member, ['discussion_id' => $this->createDiscussion()->id]);

        $this->postComment($this->other, ['parent_id' => $elsewhere->id])->assertNotFound();
        $this->assertSame(1, Comment::count());
    }

    public function test_deleting_a_comment_with_replies_keeps_the_replies(): void
    {
        $comment = $this->comment($this->member, ['comment' => 'Something to hide', 'spot_x' => 1, 'spot_y' => 1]);
        $reply = $this->comment($this->other, ['parent_id' => $comment->id]);

        $this->actingAs($this->member)->delete(route('delete.comment', ['id' => $comment->id]))->assertRedirect();
        $this->get($this->show())->assertOk()
            ->assertSee('This comment was deleted.')
            ->assertSee('Comment by Ceca')
            ->assertDontSee('Something to hide')
            ->assertSee('1 comment');
        $this->assertDatabaseMissing('comments', ['comment' => 'Something to hide']);

        // Once the last reply goes, nothing is left to hold in place.
        $this->actingAs($this->other)->delete(route('delete.comment', ['id' => $reply->id]));
        $this->assertSame(0, Comment::count());
    }

    public function test_only_authors_can_edit_their_comments(): void
    {
        $comment = $this->comment($this->member);
        $url = route('comments.update', ['id' => $comment->id]);

        $this->actingAs($this->other)->patch($url, ['comment' => 'Changed'])->assertForbidden();
        $this->actingAs($this->admin)->patch($url, ['comment' => 'Changed'])->assertForbidden();
        $this->actingAs($this->member)->patch($url, ['comment' => ' '])->assertSessionHasErrorsIn("edit{$comment->id}", 'comment');
        $this->actingAs($this->member)->patch($url, ['comment' => 'Changed'])->assertSessionHasNoErrors();

        $this->assertSame('Changed', $comment->fresh()->comment);
        $this->get($this->show())->assertSee(', edited');
    }

    // Text

    public function test_text_is_escaped_and_addresses_become_links(): void
    {
        $this->comment($this->member, ['comment' => '<img src=x onerror=alert(1)> see https://example.com/a?b=1&c="x" and javascript:alert(1).']);

        $this->get($this->show())->assertOk()
            ->assertDontSee('<img src=x', false)
            ->assertSee('<a href="https://example.com/a?b=1&amp;c=" rel="nofollow ugc noopener"', false)
            ->assertDontSee('href="javascript', false);
    }

    // Likes, best answers, saving

    public function test_members_can_like_what_others_wrote(): void
    {
        $comment = $this->comment($this->member);

        foreach (['discussion' => $this->discussion, 'comment' => $comment] as $type => $item) {
            $url = route('like', ['type' => $type, 'id' => $item->id]);
            $this->actingAs($this->other)->postJson($url)->assertExactJson(['active' => true, 'count' => 1]);
            $this->actingAs($this->admin)->postJson($url)->assertExactJson(['active' => true, 'count' => 2]);
            $this->actingAs($this->other)->postJson($url)->assertExactJson(['active' => false, 'count' => 1]);
            $this->actingAs($this->other)->post($url)->assertRedirect();
            $this->assertSame(2, $item->likes()->count());
        }

        $this->actingAs($this->author)->post(route('like', ['type' => 'discussion', 'id' => $this->discussion->id]))->assertForbidden();
        $this->actingAs($this->member)->post(route('like', ['type' => 'comment', 'id' => $comment->id]))->assertForbidden();
    }

    public function test_guests_cannot_react(): void
    {
        foreach (['like', 'report'] as $route) {
            $this->post(route($route, ['type' => 'discussion', 'id' => $this->discussion->id]))->assertRedirect(route('login'));
        }
        $this->post(route('discussions.save', ['id' => $this->discussion->id]))->assertRedirect(route('login'));
    }

    public function test_hidden_discussions_cannot_be_liked_reported_or_saved(): void
    {
        $hidden = $this->createDiscussion(['approved' => 0]);
        $this->actingAs($this->member);

        $this->post(route('like', ['type' => 'discussion', 'id' => $hidden->id]))->assertForbidden();
        $this->post(route('report', ['type' => 'discussion', 'id' => $hidden->id]), ['reason' => 'spam'])->assertForbidden();
        $this->post(route('discussions.save', ['id' => $hidden->id]))->assertNotFound();
    }

    public function test_the_author_picks_the_best_answer(): void
    {
        $comment = $this->comment($this->member);
        $url = route('comments.best', ['id' => $comment->id]);

        $this->actingAs($this->member)->post($url)->assertForbidden();
        $this->actingAs($this->author)->post($url)->assertRedirect();
        $this->assertEquals($comment->id, $this->discussion->fresh()->best_comment_id);
        $this->assertSame([ForumActivity::BEST_ANSWER], $this->kinds($this->member));
        $this->get($this->show())->assertSee('Best answer by Boris');
        $this->get('/?category=' . $this->category->id)->assertSee('Answered');

        $this->post($url);
        $this->assertNull($this->discussion->fresh()->best_comment_id);

        $this->post($url);
        $comment->fresh()->remove();
        $this->assertNull($this->discussion->fresh()->best_comment_id);
    }

    public function test_discussions_can_be_saved_for_later(): void
    {
        $url = route('discussions.save', ['id' => $this->discussion->id]);

        $this->actingAs($this->member)->postJson($url)->assertExactJson(['active' => true]);
        $this->get(route('saved'))->assertOk()->assertSee('A topic');
        $this->actingAs($this->other)->get(route('saved'))->assertOk()->assertDontSee('A topic');

        // It disappears from the list while it is not public.
        $this->discussion->forceFill(['approved' => 0])->save();
        $this->actingAs($this->member)->get(route('saved'))->assertDontSee('A topic');
        $this->discussion->forceFill(['approved' => 1])->save();

        $this->postJson($url)->assertExactJson(['active' => false]);
        $this->get(route('saved'))->assertDontSee('A topic');
    }

    // Locked

    public function test_nobody_but_admins_can_comment_on_a_locked_discussion(): void
    {
        $comment = $this->comment($this->member);
        $this->actingAs($this->admin)->post(route('admin.lock', ['id' => $this->discussion->id]));

        $this->postComment($this->member, [])->assertForbidden();
        $this->actingAs($this->member)->patch(route('comments.update', ['id' => $comment->id]), ['comment' => 'x'])->assertForbidden();
        $this->get($this->show())->assertOk()->assertSee('This discussion is locked');
        $this->postComment($this->admin, [])->assertRedirect();
    }

    // Notifications

    public function test_the_right_people_hear_about_comments(): void
    {
        $this->postComment($this->member, ['comment' => 'Nice']);
        $comment = Comment::sole();
        $this->assertSame([ForumActivity::COMMENT], $this->kinds($this->author));
        $this->assertSame([], $this->kinds($this->member));

        $this->postComment($this->other, ['parent_id' => $comment->id]);
        $this->assertSame([ForumActivity::REPLY], $this->kinds($this->member));
        $this->assertCount(2, $this->kinds($this->author));

        // The author's reply tells the member, not the author.
        $this->postComment($this->author, ['parent_id' => $comment->id]);
        $this->assertCount(2, $this->kinds($this->member));
        $this->assertCount(2, $this->kinds($this->author));

        // Replying to the author of the discussion sends one message, not two.
        $own = $this->comment($this->author);
        $this->postComment($this->member, ['parent_id' => $own->id]);
        $this->assertCount(3, $this->kinds($this->author));
    }

    public function test_notifications_are_listed_opened_and_marked_as_read(): void
    {
        $this->postComment($this->member, ['comment' => 'Nice photo']);
        $notification = $this->author->notifications()->sole();

        $this->actingAs($this->author)->get(route('notifications'))->assertOk()
            ->assertSee('Boris commented on “A topic”')->assertSee('Nice photo')->assertSee('Notifications, 1 new');
        $this->actingAs($this->member)->get(route('notifications.open', ['id' => $notification->id]))->assertNotFound();

        $this->actingAs($this->author)->get(route('notifications.open', ['id' => $notification->id]))
            ->assertRedirect($this->show() . '#comment-' . Comment::sole()->id);
        $this->assertNotNull($notification->fresh()->read_at);

        $this->postComment($this->other, []);
        $this->actingAs($this->author)->post(route('notifications.read'));
        $this->assertSame(0, $this->author->unreadNotifications()->count());
    }

    public function test_notifications_never_quote_a_deleted_comment(): void
    {
        $this->postComment($this->member, ['comment' => 'Deleted at once']);
        $this->postComment($this->member, ['comment' => 'Deleted after a reply']);
        [$first, $second] = Comment::oldest('id')->get();
        $this->postComment($this->other, ['comment' => 'The reply', 'parent_id' => $second->id]);

        foreach ([$first, $second] as $comment) {
            $this->actingAs($this->member)->delete(route('delete.comment', ['id' => $comment->id]));
        }

        $this->assertSame(['The reply'], $this->author->notifications()->get()->pluck('data.text')->all());
    }

    public function test_notifications_go_when_the_discussion_goes(): void
    {
        $this->postComment($this->member, []);
        $photo = $this->photoPath($this->discussion->photo);
        $this->assertFileExists($photo);

        $this->actingAs($this->author)->delete(route('discussions.delete', ['id' => $this->discussion->id]));

        $this->assertSame(0, $this->author->notifications()->count());
        $this->assertFileDoesNotExist($photo);
        $this->get(route('notifications'))->assertOk();
    }
}
