<?php

namespace Tests\Feature;

use App\Ai\Agents\DraftReply;
use App\Enums\LifeEvent;
use App\Jobs\DraftSuggestion;
use App\Models\Listen;
use App\Models\Mention;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class DraftSuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_job_saves_the_reply_and_clears_drafting(): void
    {
        $mention = $this->waitingMention();

        DraftSuggestion::dispatchSync($mention->listen, $mention);

        $mention->refresh();

        $this->assertFalse($mention->drafting);
        $this->assertStringStartsWith('Congratulations, Sara!', (string) $mention->suggestion?->body);
    }

    public function test_templates_are_used_when_drafting_is_turned_off(): void
    {
        config(['services.openai.key' => 'test']);
        DraftReply::fake();

        $mention = $this->waitingMention(draftReplies: false);

        DraftSuggestion::dispatchSync($mention->listen, $mention);

        DraftReply::assertNeverPrompted();
        $this->assertStringStartsWith('Congratulations, Sara!', (string) $mention->refresh()->suggestion?->body);
    }

    public function test_the_reason_is_saved_when_no_reply_is_suggested(): void
    {
        config(['services.openai.key' => 'test']);
        DraftReply::fake([
            ['reply' => null, 'reason' => "someone else's news"],
        ]);

        $mention = $this->waitingMention();

        DraftSuggestion::dispatchSync($mention->listen, $mention);

        $mention->refresh();

        $this->assertFalse($mention->drafting);
        $this->assertNull($mention->suggestion);
        $this->assertSame("someone else's news", $mention->reply_reason);
    }

    public function test_a_failed_job_clears_drafting(): void
    {
        $mention = $this->waitingMention();

        (new DraftSuggestion($mention->listen, $mention))->failed(new RuntimeException('down'));

        $this->assertFalse($mention->refresh()->drafting);
    }

    private function waitingMention(bool $draftReplies = true): Mention
    {
        $user = User::factory()->create(['draft_replies' => $draftReplies]);
        $listen = Listen::query()->create([
            'user_id' => $user->id,
            'life_event' => LifeEvent::Baby,
            'keywords' => ['just had a baby'],
        ]);

        return Mention::query()->create([
            'listen_id' => $listen->id,
            'user_id' => $user->id,
            'platform' => 'bluesky',
            'external_id' => 'at://did/post/baby',
            'author_name' => 'Sara Kola',
            'author_handle' => 'sara.kola',
            'body' => 'We just had a baby last night.',
            'url' => 'https://bsky.app/profile/sara.kola/post/baby',
            'sensitive' => false,
            'drafting' => true,
        ]);
    }
}
