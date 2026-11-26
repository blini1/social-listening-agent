<?php

namespace Tests\Feature;

use App\Enums\LifeEvent;
use App\Enums\SuggestionStatus;
use App\Models\Listen;
use App\Models\Mention;
use App\Models\Suggestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListeningModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_search_keeps_its_posts_and_one_reply(): void
    {
        $user = User::factory()->create();
        $listen = Listen::query()->create([
            'user_id' => $user->id,
            'life_event' => LifeEvent::Loss,
            'keywords' => ['lost my dad'],
        ]);
        $mention = Mention::query()->create([
            'listen_id' => $listen->id,
            'user_id' => $user->id,
            'platform' => 'bluesky',
            'external_id' => 'at://did/post/example',
            'author_name' => 'Sara Kola',
            'author_handle' => 'sara.kola',
            'body' => 'Lost my dad last week.',
            'url' => 'https://bsky.app/profile/sara.kola/post/example',
            'sensitive' => true,
        ]);
        $suggestion = Suggestion::query()->create([
            'mention_id' => $mention->id,
            'body' => 'Hi Sara, I am sorry about your dad.',
            'status' => SuggestionStatus::New,
        ]);

        $this->assertSame($user->id, $listen->user->id);
        $this->assertTrue($listen->mentions->first()->is($mention));
        $this->assertTrue($mention->suggestion->is($suggestion));
        $this->assertSame(LifeEvent::Loss, $listen->life_event);
        $this->assertSame(['lost my dad'], $listen->keywords);
        $this->assertTrue($mention->sensitive);
        $this->assertSame(SuggestionStatus::New, $suggestion->status);
    }
}
