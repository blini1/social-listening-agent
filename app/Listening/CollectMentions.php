<?php

namespace App\Listening;

use App\Enums\LifeEvent;
use App\Enums\SuggestionStatus;
use App\Models\Listen;
use App\Models\Mention;

class CollectMentions
{
    public function __construct(
        private BlueskyListener $listener,
        private SuggestReply $replies,
    ) {}

    public function collect(Listen $listen): int
    {
        $saved = 0;

        foreach ($this->listener->search(array_values($listen->keywords)) as $post) {
            $sensitive = $this->isSensitive($listen, $post['body']);

            $mention = Mention::query()->firstOrCreate(
                [
                    'user_id' => $listen->user_id,
                    'platform' => $post['platform'],
                    'external_id' => $post['external_id'],
                ],
                [
                    'listen_id' => $listen->id,
                    'author_name' => $post['author_name'],
                    'author_handle' => $post['author_handle'],
                    'body' => $post['body'],
                    'url' => $post['url'],
                    'posted_at' => $post['posted_at'],
                    'sensitive' => $sensitive,
                ],
            );

            if ($mention->wasRecentlyCreated) {
                $saved++;
                $this->writeSuggestion($listen, $mention);
            } elseif ($sensitive && ! $mention->sensitive) {
                $mention->update(['sensitive' => true]);
                $this->writeSuggestion($listen, $mention);
            }
        }

        return $saved;
    }

    private function isSensitive(Listen $listen, string $text): bool
    {
        if ($listen->life_event === LifeEvent::Loss) {
            return true;
        }

        return $this->contains($text, config('listening.loss_phrases'))
            || $this->contains($text, config('listening.sensitive_phrases'));
    }

    /**
     * @param  list<string>  $phrases
     */
    private function contains(string $text, array $phrases): bool
    {
        $haystack = mb_strtolower($text);

        foreach ($phrases as $phrase) {
            if (str_contains($haystack, mb_strtolower($phrase))) {
                return true;
            }
        }

        return false;
    }

    private function writeSuggestion(Listen $listen, Mention $mention): void
    {
        $body = $this->replies->write($listen, $mention);
        $suggestion = $mention->suggestion;

        if ($body === null) {
            return;
        }

        if ($suggestion === null) {
            $mention->suggestion()->create([
                'body' => $body,
                'status' => SuggestionStatus::New,
            ]);

            return;
        }

        if ($suggestion->status === SuggestionStatus::Dismissed) {
            return;
        }

        if ($mention->sensitive) {
            $suggestion->update([
                'body' => $body,
                'status' => SuggestionStatus::New,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            return;
        }

        if ($suggestion->status === SuggestionStatus::New) {
            $suggestion->update(['body' => $body]);
        }
    }
}
