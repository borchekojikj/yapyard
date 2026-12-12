<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Like;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

class ProfileTest extends ForumTestCase
{
    public function test_profiles_show_public_activity_only(): void
    {
        $this->createDiscussion(['title' => 'Still waiting', 'approved' => 0]);
        $this->discussion->toggleLike($this->member);
        $this->comment($this->author);
        $url = route('members.show', ['id' => $this->author->id]);

        $this->get($url)->assertOk()
            ->assertSee('Aneta')->assertSee('A topic')
            ->assertSeeInOrder(['<strong>1</strong> discussion', '<strong>1</strong> comment', '<strong>1</strong> like'], false)
            ->assertDontSee('Still waiting')
            ->assertDontSee($this->author->email);
        $this->actingAs($this->author)->get($url)->assertSee('Still waiting');
    }

    public function test_members_can_change_their_profile(): void
    {
        $this->actingAs($this->member)->get(route('profile.edit'))->assertOk();
        $data = ['name' => 'Boris B', 'email' => 'boris@example.com', 'bio' => 'I like trains.'];

        $this->post(route('profile.update'), ['email' => $this->other->email] + $data)->assertSessionHasErrors('email');
        // Wrapped, because a fake file goes by its name where a real upload goes by its contents.
        $script = UploadedFile::fake()->createWithContent('a.jpg', '<?php');
        $this->post(route('profile.update'), $data + ['avatar' => new UploadedFile($script->getPathname(), 'a.jpg', 'image/jpeg', null, true)])
            ->assertSessionHasErrors('avatar');
        $this->post(route('profile.update'), $data + ['role_id' => 2, 'avatar' => UploadedFile::fake()->image('me.png')])->assertSessionHasNoErrors();

        $member = $this->member->fresh();
        $this->assertSame(['Boris B', 'boris@example.com', 'I like trains.', 1], [$member->name, $member->email, $member->bio, (int) $member->role_id]);
        $this->assertFileExists($this->photoPath($member->avatar));

        $this->post(route('profile.update'), $data + ['remove_avatar' => 1]);
        $this->assertNull($member->fresh()->avatar);
        $this->assertFileDoesNotExist($this->photoPath($member->avatar));
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $new = ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'];
        $this->actingAs($this->member);

        $this->post(route('profile.password'), ['current_password' => 'wrong'] + $new)->assertSessionHasErrorsIn('password', 'current_password');
        $this->post(route('profile.password'), ['current_password' => 'password'] + $new)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('a-new-password', $this->member->fresh()->password));
    }

    public function test_deleting_an_account_removes_everything_personal(): void
    {
        $elsewhere = $this->createDiscussion(['user_id' => $this->other->id, 'title' => 'By someone else']);
        $alone = $this->comment($this->author, ['discussion_id' => $elsewhere->id]);
        $answered = $this->comment($this->author, ['discussion_id' => $elsewhere->id, 'comment' => 'Personal words']);
        $reply = $this->comment($this->member, ['discussion_id' => $elsewhere->id, 'parent_id' => $answered->id]);
        $elsewhere->toggleLike($this->author);
        Bookmark::create(['user_id' => $this->author->id, 'discussion_id' => $elsewhere->id]);
        $email = $this->author->email;

        $this->actingAs($this->author)->delete(route('profile.destroy'), ['confirm_password' => 'wrong'])
            ->assertSessionHasErrorsIn('userDeletion', 'confirm_password');
        $this->delete(route('profile.destroy'), ['confirm_password' => 'password'])->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNull($this->discussion->fresh());
        $this->assertFileDoesNotExist($this->photoPath($this->discussion->photo));
        $this->assertNull($alone->fresh());
        $this->assertNotNull($reply->fresh());
        $this->assertSame([0, 0], [Like::count(), Bookmark::count()]);
        $this->assertDatabaseMissing('users', ['name' => 'Aneta']);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->assertDatabaseMissing('comments', ['comment' => 'Personal words']);

        $this->get($this->show($elsewhere))->assertOk()->assertSee('Comment by Boris')->assertDontSee('Aneta');
        $this->get(route('members.show', ['id' => $this->author->id]))->assertNotFound();

        // The address is free again.
        $this->post(route('register'), ['name' => 'Back', 'email' => $email, 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasNoErrors();
    }

    public function test_an_account_nobody_replied_to_is_deleted_completely(): void
    {
        $this->comment($this->member);

        $this->actingAs($this->member)->delete(route('profile.destroy'), ['confirm_password' => 'password']);

        $this->assertNull(User::find($this->member->id));
        $this->assertSame(0, Comment::count());
        $this->assertSame(1, Discussion::count());
    }

    public function test_the_last_admin_cannot_leave(): void
    {
        $this->actingAs($this->admin)->delete(route('profile.destroy'), ['confirm_password' => 'password'])->assertSessionHas('error');

        $this->assertNotNull($this->admin->fresh());
    }
}
