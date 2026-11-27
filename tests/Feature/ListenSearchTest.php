<?php

namespace Tests\Feature;

use App\Enums\SuggestionStatus;
use App\Jobs\DraftSuggestion;
use App\Models\Listen;
use App\Models\Mention;
use App\Models\Suggestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListenSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_search_saves_the_posts(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('We just had a baby last night.', 'abc')],
            ]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('listening.store'), [
                'life_event' => 'baby',
                'keywords' => 'just had a baby, newborn',
            ])
            ->assertRedirect(route('listening.index'));

        $mention = Mention::query()->first();

        $this->assertNotNull($mention);
        $this->assertSame($user->id, $mention->user_id);
        $this->assertSame('Sara Kola', $mention->author_name);
        $this->assertSame('https://bsky.app/profile/sara.kola/post/abc', $mention->url);
        $this->assertFalse($mention->sensitive);
        $this->assertSame(
            'Congratulations, Sara! Welcome to the world, little one.',
            $mention->suggestion->body,
        );
        $this->assertSame('new', $mention->suggestion->status->value);

        $this->actingAs($user)
            ->get(route('listening.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'mentions.0.suggestion.body',
                    'Congratulations, Sara! Welcome to the world, little one.',
                )
                ->where('mentions.0.suggestion.reviewed_at', null)
                ->where('mentions.0.listen.life_event', 'baby')
                ->where('mentions.0.listen.keywords', ['just had a baby', 'newborn']));
    }

    public function test_mentioning_a_baby_is_not_treated_as_their_news(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('If I had a baby, I would be terrified.', 'mnv')],
            ]),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('listening.store'), [
                'life_event' => 'baby',
                'keywords' => 'newborn',
            ]);

        $this->assertNull(Mention::query()->first()->suggestion);
    }

    public function test_a_sensitive_post_is_flagged_and_not_saved_twice(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('Our newborn has been in hospital all week.', 'def')],
            ]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'baby',
            'keywords' => 'newborn',
        ]);

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'baby',
            'keywords' => 'newborn',
        ]);

        $this->assertSame(1, Mention::query()->count());
        $this->assertSame(0, Suggestion::query()->count());
        $this->assertTrue(Mention::query()->first()->sensitive);
        $this->assertNull(Mention::query()->first()->suggestion);
    }

    public function test_loss_searches_are_always_flagged(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('Thinking about my dad today.', 'ghi')],
            ]),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('listening.store'), [
                'life_event' => 'loss',
            ])
            ->assertRedirect(route('listening.index'));

        $this->assertTrue(Mention::query()->first()->sensitive);
        $this->assertSame(
            'I\'m so sorry for your loss, Sara. Thinking of you.',
            Mention::query()->first()->suggestion->body,
        );
    }

    public function test_keywords_are_searched_with_or(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response(['posts' => []]),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('listening.store'), [
                'life_event' => 'baby',
                'keywords' => 'just had a baby, newborn',
            ]);

        Http::assertSent(function (Request $request): bool {
            return $request['q'] === '"just had a baby" || "newborn"';
        });
    }

    public function test_a_post_found_again_by_a_loss_search_becomes_sensitive(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('Thinking about my dad today.', 'ghi')],
            ]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'baby',
            'keywords' => 'newborn',
        ]);

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'loss',
        ]);

        $this->assertSame(1, Mention::query()->count());
        $this->assertTrue(Mention::query()->first()->sensitive);
        $this->assertSame(
            'I\'m so sorry for your loss, Sara. Thinking of you.',
            Mention::query()->first()->suggestion->body,
        );
    }

    public function test_an_approved_reply_is_kept_when_the_post_is_found_again(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('We just had a baby last night.', 'abc')],
            ]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'baby',
            'keywords' => 'just had a baby',
        ]);

        $suggestion = Mention::query()->first()->suggestion;
        $suggestion->update([
            'body' => 'Kept by the reviewer.',
            'status' => SuggestionStatus::Approved,
        ]);

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'baby',
            'keywords' => 'just had a baby',
        ]);

        $suggestion->refresh();

        $this->assertSame('Kept by the reviewer.', $suggestion->body);
        $this->assertSame(SuggestionStatus::Approved, $suggestion->status);
    }

    public function test_an_approved_reply_goes_back_to_review_when_the_post_becomes_sensitive(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('We just had a baby last night.', 'abc')],
            ]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'baby',
            'keywords' => 'just had a baby',
        ]);

        Mention::query()->first()->suggestion->update([
            'body' => 'Kept by the reviewer.',
            'status' => SuggestionStatus::Approved,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($user)->post(route('listening.store'), [
            'life_event' => 'loss',
        ]);

        $suggestion = Mention::query()->first()->suggestion;

        $this->assertSame('I\'m so sorry for your loss, Sara. Thinking of you.', $suggestion->body);
        $this->assertSame(SuggestionStatus::New, $suggestion->status);
        $this->assertNull($suggestion->reviewed_by);
        $this->assertNull($suggestion->reviewed_at);
    }

    public function test_a_failed_search_shows_an_error_and_keeps_nothing(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([], 500),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('listening.store'), [
                'life_event' => 'baby',
                'keywords' => 'newborn',
            ])
            ->assertSessionHasErrors('keywords');

        $this->assertSame(0, Listen::query()->count());
    }

    public function test_a_keyword_that_is_too_long_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('listening.store'), [
                'keywords' => str_repeat('a', 81),
            ])
            ->assertSessionHasErrors([
                'keywords.0' => 'The keyword field must not be greater than 80 characters.',
            ]);

        $this->assertSame(0, Listen::query()->count());
    }

    public function test_a_search_queues_a_reply_for_each_new_post(): void
    {
        Queue::fake();

        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [
                    $this->blueskyPost('We just had a baby last night.', 'abc'),
                    $this->blueskyPost('Our newborn came home today.', 'def'),
                ],
            ]),
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('listening.store'), [
                'life_event' => 'baby',
                'keywords' => 'just had a baby',
            ]);

        Queue::assertPushed(DraftSuggestion::class, 2);
        $this->assertSame(2, Mention::query()->where('drafting', true)->count());
        $this->assertSame(0, Suggestion::query()->count());
    }

    public function test_a_search_uses_the_saved_post_limit_and_time_range(): void
    {
        $this->travelTo('2026-11-27 12:00:00');

        Http::fake([
            'api.bsky.app/*' => Http::response(['posts' => []]),
        ]);

        $this->actingAs(User::factory()->create(['search_limit' => 5, 'search_days' => 7]))
            ->post(route('listening.store'), [
                'life_event' => 'baby',
                'keywords' => 'newborn',
            ]);

        Http::assertSent(function (Request $request): bool {
            return $request['limit'] === 5 && $request['since'] === '2026-11-20T12:00:00Z';
        });
    }

    public function test_the_page_counts_posts_waiting_for_a_reply(): void
    {
        $user = User::factory()->create();
        $listen = Listen::query()->create([
            'user_id' => $user->id,
            'life_event' => 'baby',
            'keywords' => ['newborn'],
        ]);
        Mention::query()->create([
            'listen_id' => $listen->id,
            'user_id' => $user->id,
            'platform' => 'bluesky',
            'external_id' => 'at://did/post/waiting',
            'author_name' => 'Sara Kola',
            'author_handle' => 'sara.kola',
            'body' => 'We just had a baby last night.',
            'url' => 'https://bsky.app/profile/sara.kola/post/waiting',
            'sensitive' => false,
            'drafting' => true,
        ]);

        $this->actingAs($user)
            ->get(route('listening.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('drafting', 1)
                ->where('mentions.0.drafting', true));
    }

    public function test_the_page_shows_every_saved_post(): void
    {
        $user = User::factory()->create();
        $listen = Listen::query()->create([
            'user_id' => $user->id,
            'life_event' => 'baby',
            'keywords' => ['newborn'],
        ]);

        foreach (range(1, 60) as $number) {
            Mention::query()->create([
                'listen_id' => $listen->id,
                'user_id' => $user->id,
                'platform' => 'bluesky',
                'external_id' => 'at://did/post/'.$number,
                'author_name' => 'Sara Kola',
                'author_handle' => 'sara.kola',
                'body' => 'We just had a baby last night.',
                'url' => 'https://bsky.app/profile/sara.kola/post/'.$number,
                'sensitive' => false,
            ]);
        }

        $this->actingAs($user)
            ->get(route('listening.index'))
            ->assertInertia(fn (Assert $page) => $page->has('mentions', 60));
    }

    /**
     * @return array<string, mixed>
     */
    private function blueskyPost(string $text, string $rkey): array
    {
        return [
            'uri' => 'at://did:plc:abc/app.bsky.feed.post/'.$rkey,
            'author' => [
                'displayName' => 'Sara Kola',
                'handle' => 'sara.kola',
            ],
            'record' => [
                'text' => $text,
                'createdAt' => '2026-11-26T09:40:00.000Z',
            ],
        ];
    }
}
