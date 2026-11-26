<?php

namespace Tests\Feature;

use App\Models\Mention;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ListenSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_search_saves_the_posts(): void
    {
        Http::fake([
            'api.bsky.app/*' => Http::response([
                'posts' => [$this->blueskyPost('We brought the baby home today.', 'abc')],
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
        $this->assertTrue(Mention::query()->first()->sensitive);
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
