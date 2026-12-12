<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\Report;
use App\Notifications\ForumActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;

class AdminTest extends ForumTestCase
{
    private function send($user, array $changes = [])
    {
        return $this->actingAs($user)->post(route('discussions.store'), $changes + [
            'title' => 'Fresh topic', 'desc' => 'Description', 'category_id' => $this->category->id,
            'photo' => UploadedFile::fake()->image('photo.jpg'),
        ]);
    }

    public function test_every_admin_address_is_closed_to_members_and_guests(): void
    {
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->getName() ?? '', 'admin.') && $route->getName() !== 'discussions.approve') {
                continue;
            }

            $url = '/' . str_replace('{id}', $this->discussion->id, $route->uri());
            auth()->logout();
            $this->call($route->methods()[0], $url)->assertRedirect(route('login'));
            $this->actingAs($this->member)->call($route->methods()[0], $url)->assertForbidden();
            $checked++;
        }

        $this->assertGreaterThan(12, $checked);
    }

    // Approval

    public function test_a_rejected_discussion_can_be_changed_and_sent_again(): void
    {
        $this->send($this->member)->assertRedirect(route('home'));
        $discussion = Discussion::latest('id')->first();
        $this->assertFalse($discussion->approved);

        $reject = route('admin.reject', ['id' => $discussion->id]);
        $this->actingAs($this->admin)->post($reject)->assertSessionHasErrorsIn("reject{$discussion->id}", 'reason');
        $this->post($reject, ['reason' => 'The photo is blurry.']);
        $this->assertCount(0, $this->get(route('admin.waiting'))->viewData('discussions'));

        $notification = $this->member->notifications()->sole();
        $this->assertSame([ForumActivity::REJECTED, 'The photo is blurry.'], [$notification->data['kind'], $notification->data['text']]);
        $this->actingAs($this->member)->get($this->show($discussion))->assertOk()->assertSee('The photo is blurry.');
        $this->actingAs($this->other)->get($this->show($discussion))->assertNotFound();

        $this->actingAs($this->member)->post(route('discussions.update', ['id' => $discussion->id]), [
            'title' => 'Sharper topic', 'desc' => 'Description', 'category_id' => $this->category->id, 'keep_photo' => 1,
        ]);
        $this->actingAs($this->admin)->get(route('admin.waiting'))->assertSee('Sharper topic');

        $this->post(route('discussions.approve', ['id' => $discussion->id]));
        $this->assertTrue($discussion->fresh()->approved);
        $this->assertNull($discussion->fresh()->rejection_reason);
        $this->assertSame(2, $this->member->notifications()->count());
        $this->actingAs($this->other)->get($this->show($discussion))->assertOk();
    }

    public function test_admins_and_trusted_members_publish_directly(): void
    {
        $this->send($this->admin);
        $this->assertTrue(Discussion::latest('id')->first()->approved);

        config(['forum.trusted_after' => 2]);
        $this->send($this->author);
        $this->assertFalse(Discussion::latest('id')->first()->approved);

        $this->createDiscussion();
        $this->send($this->author);
        $this->assertTrue(Discussion::latest('id')->first()->approved);

        config(['forum.trusted_after' => 0]);
        $this->send($this->author);
        $this->assertFalse(Discussion::latest('id')->first()->approved);
    }

    public function test_an_admins_edit_does_not_hide_a_discussion(): void
    {
        $this->actingAs($this->admin)->post(route('discussions.update', ['id' => $this->discussion->id]), [
            'title' => 'Typo fixed', 'desc' => 'Description', 'category_id' => $this->category->id, 'keep_photo' => 1,
        ]);

        $this->assertSame(['Typo fixed', true], [$this->discussion->fresh()->title, $this->discussion->fresh()->approved]);
        $this->assertSame($this->author->id, $this->discussion->fresh()->user_id);
    }

    public function test_admins_can_keep_a_discussion_at_the_top(): void
    {
        $this->createDiscussion(['title' => 'Second']);
        $this->createDiscussion(['title' => 'Third']);
        $this->actingAs($this->admin)->post(route('admin.pin', ['id' => $this->discussion->id]));

        $this->assertSame('A topic', $this->get('/?category=' . $this->category->id)->viewData('discussions')->first()->title);
    }

    // Reports

    public function test_reports_can_be_closed_or_acted_on(): void
    {
        $comment = $this->comment($this->member, ['comment' => 'Buy my stuff']);
        $url = route('report', ['type' => 'comment', 'id' => $comment->id]);

        $this->actingAs($this->member)->post($url, ['reason' => 'spam'])->assertForbidden();
        $this->actingAs($this->other)->post($url, ['reason' => 'nonsense'])->assertSessionHasErrors('reason');
        $this->post($url, ['reason' => 'spam', 'note' => 'Third time today']);
        $this->post($url, ['reason' => 'abuse']);
        $this->actingAs($this->author)->post($url, ['reason' => 'spam']);
        $this->assertSame(2, Report::count());

        $this->actingAs($this->admin)->get(route('admin.reports'))->assertOk()
            ->assertSee('Buy my stuff')->assertSee('Insults or harassment')->assertSee('Reported by');

        $this->post(route('admin.reports.dismiss', ['id' => Report::first()->id]));
        $this->assertSame(0, Report::open()->count());
        $this->assertNotNull($comment->fresh());

        $this->actingAs($this->other)->post($url, ['reason' => 'spam']);
        $this->assertSame(1, Report::open()->count());
        $this->actingAs($this->admin)->post(route('admin.reports.remove', ['id' => Report::open()->sole()->id]));
        $this->assertSame([0, 0], [Comment::count(), Report::count()]);

        $this->actingAs($this->other)->post(route('report', ['type' => 'discussion', 'id' => $this->discussion->id]), ['reason' => 'photo']);
        $this->actingAs($this->admin)->get(route('admin.reports'))->assertOk()->assertSee('Remove the discussion');
        $this->post(route('admin.reports.remove', ['id' => Report::sole()->id]));
        $this->assertNull($this->discussion->fresh());
    }

    // Members

    public function test_suspended_members_are_logged_out_and_stay_out(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.suspend', ['id' => $this->member->id]));
        $this->assertTrue($this->member->fresh()->isSuspended());

        $this->actingAs($this->member->fresh())->get('/')->assertRedirect(route('login'));
        $this->assertGuest();

        $login = ['email' => $this->member->email, 'password' => 'password'];
        $this->post(route('login'), $login)->assertSessionHasErrors(['email' => 'This account is suspended.']);
        $this->assertGuest();
        $this->post(route('login'), ['password' => 'wrong'] + $login)->assertSessionDoesntHaveErrors(['email' => 'This account is suspended.']);

        $this->actingAs($this->admin)->post(route('admin.users.suspend', ['id' => $this->member->id]));
        auth()->logout();
        $this->post(route('login'), $login);
        $this->assertAuthenticatedAs($this->member);
    }

    public function test_admins_manage_members_but_not_themselves(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.users.role', ['id' => $this->member->id]));
        $this->assertTrue($this->member->fresh()->isAdmin());
        $this->post(route('admin.users.suspend', ['id' => $this->member->id]))->assertSessionHas('error');
        $this->assertFalse($this->member->fresh()->isSuspended());

        $this->post(route('admin.users.role', ['id' => $this->admin->id]))->assertForbidden();
        $this->post(route('admin.users.suspend', ['id' => $this->admin->id]))->assertForbidden();

        $this->get(route('admin.users') . '?q[]=x')->assertOk();
        $this->get(route('admin.users', ['q' => $this->other->email]))->assertOk()->assertSee('Ceca')->assertDontSee('Aneta');
    }

    public function test_a_registered_member_can_be_made_admin_from_the_command_line(): void
    {
        $this->artisan('forum:make-admin', ['email' => $this->member->email])->assertSuccessful();
        $this->assertTrue($this->member->fresh()->isAdmin());
        $this->artisan('forum:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
    }

    // Categories

    public function test_categories_can_be_managed(): void
    {
        $this->actingAs($this->admin)->get(route('admin.categories'))->assertOk();
        $this->post(route('admin.categories.store'), ['title' => 'Food']);
        $this->post(route('admin.categories.store'), ['title' => 'Food'])->assertSessionHasErrors('title');
        $food = Category::where('title', 'Food')->sole();

        $this->patch(route('admin.categories.update', ['id' => $food->id]), ['title' => 'Cooking']);
        $this->assertSame('Cooking', $food->fresh()->title);

        $this->delete(route('admin.categories.destroy', ['id' => $this->category->id]))->assertSessionHas('error');
        $this->assertNotNull($this->category->fresh());
        $this->delete(route('admin.categories.destroy', ['id' => $food->id]));
        $this->assertNull($food->fresh());
    }
}
