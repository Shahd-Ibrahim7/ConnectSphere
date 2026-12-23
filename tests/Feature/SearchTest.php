<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Hashtag;
use App\Models\PostImage;
use App\Models\Reaction;
use Tests\FeatureTestCase;

class SearchTest extends FeatureTestCase
{
    public function test_post_search_matches_text_author_name_and_hashtag(): void
    {
        $me = $this->user();
        $author = $this->user(['name' => 'Zainab Writer', 'username' => 'zainab.w']);
        $this->makePost($author, ['body' => 'Notes about quantum gardening']);
        $tagged = $this->makePost($author, ['body' => 'Plain words']);
        $tagged->hashtags()->attach(Hashtag::create(['name' => 'Cairo']));
        $this->makePost($this->user(), ['body' => 'Completely unrelated']);

        $this->actingAs($me)->get('/explore?q=quantum')->assertSee('quantum gardening')->assertDontSee('unrelated');
        $this->get('/explore?q=Zainab')->assertSee('quantum gardening')->assertSee('Plain words')->assertDontSee('unrelated');
        $this->get('/explore?q=cairo')->assertSee('Plain words')->assertDontSee('quantum gardening');
    }

    public function test_search_never_returns_posts_the_user_cannot_see(): void
    {
        $me = $this->user();
        $author = $this->user();
        $friend = $this->user();
        $this->befriend($author, $friend);
        $this->makePost($author, ['body' => 'Secret needle', 'visibility' => 'friends']);

        $this->actingAs($me)->get('/explore?q=needle')->assertDontSee('Secret needle');
        $this->actingAs($friend)->get('/explore?q=needle')->assertSee('Secret needle');
    }

    public function test_search_excludes_group_posts(): void
    {
        $author = $this->user();
        $group = Group::factory()->create(['created_by' => $author->id]);
        $this->makePost($author, ['body' => 'Inside the group needle', 'group_id' => $group->id, 'visibility' => 'group']);

        $this->actingAs($author)->get('/explore?q=needle')->assertDontSee('Inside the group needle');
    }

    public function test_like_wildcards_are_matched_literally(): void
    {
        $me = $this->user();
        $this->makePost($this->user(), ['body' => 'We reached 100% of the goal']);
        $this->makePost($this->user(), ['body' => 'Something else entirely']);

        $this->actingAs($me)->get('/explore?q='.urlencode('%'))->assertSee('100% of the goal')->assertDontSee('Something else');
        $this->get('/explore?q='.urlencode('_'))->assertDontSee('Something else')->assertDontSee('100% of the goal');
    }

    public function test_post_filters_photos_text_and_friends(): void
    {
        $me = $this->user();
        $friend = $this->user();
        $this->befriend($me, $friend);
        $withPhoto = $this->makePost($this->user(), ['body' => 'Has a photo']);
        PostImage::factory()->create(['post_id' => $withPhoto->id, 'position' => 0]);
        $this->makePost($this->user(), ['body' => 'Only words']);
        $this->makePost($friend, ['body' => 'From my friend']);

        $this->actingAs($me);
        $this->get('/explore?filter=photos')->assertSee('Has a photo')->assertDontSee('Only words')->assertDontSee('From my friend');
        $this->get('/explore?filter=text')->assertSee('Only words')->assertSee('From my friend')->assertDontSee('Has a photo');
        $this->get('/explore?filter=friends')->assertSee('From my friend')->assertDontSee('Only words')->assertDontSee('Has a photo');
    }

    public function test_unknown_filter_values_fall_back_to_all(): void
    {
        $me = $this->user();
        $this->makePost($this->user(), ['body' => 'Visible anyway']);

        $this->actingAs($me)->get('/explore?filter=drop-table&sort=random')->assertOk()->assertSee('Visible anyway');
    }

    public function test_sort_by_popularity_puts_most_reacted_first(): void
    {
        $me = $this->user();
        $quiet = $this->makePost($this->user(), ['body' => 'Quiet post', 'created_at' => now()]);
        $hot = $this->makePost($this->user(), ['body' => 'Hot post', 'created_at' => now()->subDay()]);
        Reaction::factory()->count(3)->create(['post_id' => $hot->id]);

        $this->actingAs($me)->get('/explore?sort=popular')->assertSeeInOrder(['Hot post', 'Quiet post']);
        $this->get('/explore?sort=latest')->assertSeeInOrder(['Quiet post', 'Hot post']);
    }

    public function test_hashtag_filter(): void
    {
        $me = $this->user();
        $a = $this->makePost($this->user(), ['body' => 'About php']);
        $a->hashtags()->attach(Hashtag::create(['name' => 'PHP']));
        $this->makePost($this->user(), ['body' => 'About other things']);

        $this->actingAs($me)->get('/explore?tag=PHP')->assertSee('About php')->assertDontSee('About other things');
    }

    /** Usernames listed in the People grid (the right-hand "suggested friends" widget is not part of the search results). */
    private function handles($response): array
    {
        return collect($response->viewData('people'))->pluck('handle')->sort()->values()->all();
    }

    public function test_people_search_by_name_username_job_and_city(): void
    {
        $me = $this->user();
        $this->user(['name' => 'Someone Else', 'username' => 'else.person']);
        $noor = $this->user(['name' => 'Noor Haddad', 'username' => 'noor.h']);
        $noor->profile->update(['job_title' => 'Beekeeper', 'location' => 'Luxor, Egypt']);

        $this->actingAs($me);
        foreach (['Noor', 'noor.h', 'beekeeper', 'luxor', 'HADDAD'] as $q) {
            $this->assertSame(['noor.h'], $this->handles($this->get('/explore?tab=people&q='.$q)->assertOk()), "query: $q");
        }
        $this->assertSame([], $this->handles($this->get('/explore?tab=people&q=nobody-called-this')));
    }

    public function test_people_search_hides_yourself_and_deactivated_accounts_and_filters_by_friendship(): void
    {
        $me = $this->user(['username' => 'viewer.me']);
        $friend = $this->user(['username' => 'fiona.friend']);
        $other = $this->user(['username' => 'oscar.other']);
        $this->user(['username' => 'dora.deactivated', 'is_active' => false]);
        $this->befriend($me, $friend);

        $this->actingAs($me);
        $this->assertSame(['fiona.friend', 'oscar.other'], $this->handles($this->get('/explore?tab=people')));
        $this->assertSame(['fiona.friend'], $this->handles($this->get('/explore?tab=people&filter=friends')));
        $this->assertSame(['oscar.other'], $this->handles($this->get('/explore?tab=people&filter=others')));
    }

    public function test_people_cards_show_the_current_relationship(): void
    {
        $me = $this->user();
        $target = $this->user(['name' => 'Pending Pat']);
        \App\Models\Friendship::factory()->between($me, $target, $me)->create();

        $this->actingAs($me)->get('/explore?tab=people&q=Pending')->assertSee('Cancel request')->assertDontSee('Add friend');
    }

    public function test_user_suggestions_endpoint_returns_json_for_the_top_bar(): void
    {
        $me = $this->user(['name' => 'Me Myself']);
        $this->user(['name' => 'Amira Hassan', 'username' => 'amira.h']);
        $this->user(['name' => 'Amr Khaled', 'username' => 'amr.k']);
        $this->user(['name' => 'Zed Unrelated', 'username' => 'zed.u']);

        $this->actingAs($me)->getJson('/search/users?q=am')->assertOk()->assertJsonCount(2)
            ->assertJsonFragment(['username' => 'amira.h'])->assertJsonStructure([['name', 'username', 'job', 'avatar', 'url']]);
        $this->getJson('/search/users?q=')->assertOk()->assertExactJson([]);
        $this->getJson('/search/users?q=Me+Myself')->assertExactJson([]); // never suggests yourself
    }

    public function test_suggestions_endpoint_requires_login(): void
    {
        $this->getJson('/search/users?q=a')->assertUnauthorized();
    }

    public function test_search_text_is_escaped_in_the_page(): void
    {
        $this->actingAs($this->user())->get('/explore?q='.urlencode('"><script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
