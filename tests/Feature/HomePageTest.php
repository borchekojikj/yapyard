<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private Category $movies;
    private Category $cars;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->author = User::factory()->create(['role_id' => 1]);
        $this->movies = Category::forceCreate(['title' => 'Movies']);
        $this->cars = Category::forceCreate(['title' => 'Cars']);

        $this->createDiscussion('Approved movie topic', $this->movies, 1);
        $this->createDiscussion('Approved car topic', $this->cars, 1);
        $this->createDiscussion('Waiting movie topic', $this->movies, 0);
    }

    private function createDiscussion(string $title, Category $category, int $approved): Discussion
    {
        return Discussion::forceCreate([
            'title' => $title,
            'photo' => 'home-test-missing.png',
            'desc' => 'Description',
            'user_id' => $this->author->id,
            'category_id' => $category->id,
            'approved' => $approved,
        ]);
    }

    public function test_visitors_and_other_users_only_see_approved_discussions(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Approved movie topic')
            ->assertSee('Approved car topic')
            ->assertDontSee('Waiting movie topic');

        $this->actingAs(User::factory()->create(['role_id' => 1]))->get('/')->assertOk()
            ->assertDontSee('Waiting movie topic');
    }

    public function test_authors_see_their_own_waiting_discussions(): void
    {
        $this->actingAs($this->author)->get('/')->assertOk()
            ->assertSee('Waiting movie topic')
            ->assertSee('Waiting for approval')
            ->assertDontSee('/approve');
    }

    public function test_discussions_can_be_filtered_by_category(): void
    {
        $this->get(route('home', ['category' => $this->movies->id]))->assertOk()
            ->assertSee('Approved movie topic')
            ->assertDontSee('Approved car topic')
            ->assertDontSee('Waiting movie topic');
    }

    public function test_only_admins_see_the_approval_queue(): void
    {
        $url = route('admin.waiting');

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->author)->get($url)->assertForbidden();

        $this->actingAs(User::factory()->create(['role_id' => 2]))->get($url)->assertOk()
            ->assertSee('Waiting movie topic')
            ->assertSee('/approve')
            ->assertDontSee('Approved movie topic');
    }

    private function titlesOn(string $url): array
    {
        return $this->get($url)->assertOk()->viewData('discussions')->pluck('title')->all();
    }

    public function test_search_looks_in_titles_descriptions_and_comments(): void
    {
        $car = Discussion::where('title', 'Approved car topic')->first();
        $car->forceFill(['desc' => 'It saves 50% petrol'])->save();
        Comment::forceCreate(['comment' => 'Try a hatchback', 'discussion_id' => $car->id, 'user_id' => $this->author->id]);

        $this->assertSame(['Approved car topic'], $this->titlesOn('/?q=car'));
        $this->assertSame(['Approved car topic'], $this->titlesOn('/?q=topic+petrol'));
        $this->assertSame(['Approved car topic'], $this->titlesOn('/?q=HATCHBACK'));
        $this->assertSame([], $this->titlesOn('/?q=hatchback&category=' . $this->movies->id));
        // A percent sign is a character to look for, not a wildcard.
        $this->assertSame(['Approved car topic'], $this->titlesOn('/?q=' . urlencode('50%')));
        $this->assertSame([], $this->titlesOn('/?q=' . urlencode('%waiting%')));
        // Nobody finds what still waits for approval.
        $this->assertSame([], $this->titlesOn('/?q=waiting'));
        $this->get('/?q=' . urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_discussions_can_be_sorted(): void
    {
        $movie = Discussion::where('title', 'Approved movie topic')->first();
        $car = Discussion::where('title', 'Approved car topic')->first();
        $movie->forceFill(['created_at' => now()->subDays(3)])->save();
        $car->forceFill(['created_at' => now()->subDay()])->save();

        $this->assertSame(['Approved car topic', 'Approved movie topic'], $this->titlesOn('/?sort=unanswered'));

        Comment::forceCreate(['comment' => 'New', 'discussion_id' => $movie->id, 'user_id' => $this->author->id]);
        $movie->toggleLike(User::factory()->create());

        $this->assertSame('Approved movie topic', $this->titlesOn('/?sort=active')[0]);
        $this->assertSame('Approved movie topic', $this->titlesOn('/?sort=popular')[0]);
        $this->assertSame(['Approved car topic'], $this->titlesOn('/?sort=unanswered'));
        $this->get('/?sort=nonsense')->assertOk();
        $this->get('/?sort[]=a&q[]=b&category[]=c')->assertOk();
    }

    public function test_the_most_liked_photo_of_the_week_leads_the_home_page(): void
    {
        $movie = Discussion::where('title', 'Approved movie topic')->first();
        $car = Discussion::where('title', 'Approved car topic')->first();

        // Likes from last month no longer count.
        foreach (User::factory(3)->create() as $user) {
            $car->likes()->create(['user_id' => $user->id])->forceFill(['created_at' => now()->subMonth()])->save();
        }
        $movie->toggleLike(User::factory()->create());

        $this->get('/')->assertOk()->assertSee('Photo of the week');
        $this->assertSame($movie->id, $this->get('/')->viewData('featured')->id);
    }

    public function test_the_list_is_split_into_pages(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->createDiscussion("Extra $i", $this->cars, 1);
        }

        $first = $this->titlesOn('/?category=' . $this->cars->id);
        $second = $this->titlesOn('/?page=2&category=' . $this->cars->id);

        $this->assertCount(12, $first);
        $this->assertCount(4, $second);
        $this->assertSame([], array_intersect($first, $second));
        $this->get('/?category=' . $this->cars->id)->assertSee('Page 1 of 2');
    }

    public function test_the_main_pages_load(): void
    {
        $discussion = Discussion::first();

        foreach ([route('login'), route('register'), route('password.request'), route('discussions.show', ['id' => $discussion->id])] as $url) {
            $this->get($url)->assertOk()->assertSee(config('app.name'));
        }

        $this->actingAs($this->author)->get(route('discussions.create'))->assertOk()->assertSee('Movies');
        $this->get(route('discussions.edit', ['id' => $discussion->id]))->assertOk()->assertSee('Keep the current photo');
    }
}
