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

class ReviewSuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reply_can_be_edited(): void
    {
        $user = User::factory()->create();
        $suggestion = $this->suggestionFor($user);

        $this->actingAs($user)
            ->patch(route('suggestions.update', $suggestion), [
                'body' => 'Congratulations, Sara. Enjoy the quiet moments.',
            ])
            ->assertRedirect(route('listening.index'));

        $suggestion->refresh();

        $this->assertSame('Congratulations, Sara. Enjoy the quiet moments.', $suggestion->body);
        $this->assertSame(SuggestionStatus::Edited, $suggestion->status);
        $this->assertNull($suggestion->reviewed_by);
    }

    public function test_a_reply_that_is_too_long_is_rejected(): void
    {
        $user = User::factory()->create();
        $suggestion = $this->suggestionFor($user);

        $this->actingAs($user)
            ->from(route('listening.index'))
            ->patch(route('suggestions.update', $suggestion), [
                'body' => str_repeat('a', 281),
            ])
            ->assertSessionHasErrors('body')
            ->assertRedirect(route('listening.index'));

        $this->assertSame(SuggestionStatus::New, $suggestion->refresh()->status);
    }

    public function test_approving_a_reply_records_who_and_when(): void
    {
        $user = User::factory()->create();
        $suggestion = $this->suggestionFor($user);

        $this->actingAs($user)
            ->post(route('suggestions.approve', $suggestion))
            ->assertRedirect(route('listening.index'));

        $suggestion->refresh();

        $this->assertSame(SuggestionStatus::Approved, $suggestion->status);
        $this->assertSame($user->id, $suggestion->reviewed_by);
        $this->assertNotNull($suggestion->reviewed_at);
    }

    public function test_dismissing_a_reply_keeps_it_from_being_sent(): void
    {
        $user = User::factory()->create();
        $suggestion = $this->suggestionFor($user);

        $this->actingAs($user)
            ->post(route('suggestions.dismiss', $suggestion))
            ->assertRedirect(route('listening.index'));

        $suggestion->refresh();

        $this->assertSame(SuggestionStatus::Dismissed, $suggestion->status);
        $this->assertSame($user->id, $suggestion->reviewed_by);
        $this->assertNotNull($suggestion->reviewed_at);
    }

    public function test_someone_else_cannot_review_a_reply(): void
    {
        $suggestion = $this->suggestionFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('suggestions.approve', $suggestion))
            ->assertForbidden();

        $this->assertSame(SuggestionStatus::New, $suggestion->refresh()->status);
    }

    public function test_a_reply_can_be_written_for_a_post_without_one(): void
    {
        $user = User::factory()->create();
        $mention = $this->mentionFor($user);

        $this->actingAs($user)
            ->post(route('suggestions.store', $mention), [
                'body' => 'Congratulations, Sara! Get some rest when you can.',
            ])
            ->assertRedirect(route('listening.index'));

        $suggestion = $mention->refresh()->suggestion;

        $this->assertSame('Congratulations, Sara! Get some rest when you can.', $suggestion?->body);
        $this->assertSame(SuggestionStatus::Edited, $suggestion->status);
    }

    public function test_a_written_reply_cannot_be_empty(): void
    {
        $user = User::factory()->create();
        $mention = $this->mentionFor($user);

        $this->actingAs($user)
            ->post(route('suggestions.store', $mention), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertNull($mention->refresh()->suggestion);
    }

    public function test_someone_else_cannot_write_a_reply(): void
    {
        $mention = $this->mentionFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('suggestions.store', $mention), ['body' => 'Congratulations!'])
            ->assertForbidden();

        $this->assertNull($mention->refresh()->suggestion);
    }

    public function test_a_post_with_a_reply_cannot_get_a_second_one(): void
    {
        $user = User::factory()->create();
        $suggestion = $this->suggestionFor($user);

        $this->actingAs($user)
            ->post(route('suggestions.store', $suggestion->mention), ['body' => 'Congratulations!'])
            ->assertForbidden();

        $this->assertSame(1, Suggestion::query()->count());
    }

    private function suggestionFor(User $user): Suggestion
    {
        return Suggestion::query()->create([
            'mention_id' => $this->mentionFor($user)->id,
            'body' => 'Congratulations, Sara! Wishing you all lots of sleep and happy moments.',
            'status' => SuggestionStatus::New,
        ]);
    }

    private function mentionFor(User $user): Mention
    {
        $listen = Listen::query()->create([
            'user_id' => $user->id,
            'life_event' => LifeEvent::Baby,
            'keywords' => ['just had a baby'],
        ]);

        return Mention::query()->create([
            'listen_id' => $listen->id,
            'user_id' => $user->id,
            'platform' => 'bluesky',
            'external_id' => 'at://did/post/'.$user->id,
            'author_name' => 'Sara Kola',
            'author_handle' => 'sara.kola',
            'body' => 'We just had a baby last night.',
            'url' => 'https://bsky.app/profile/sara.kola/post/example',
            'sensitive' => false,
        ]);
    }
}
