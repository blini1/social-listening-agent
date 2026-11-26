<?php

namespace App\Listening;

use App\Enums\LifeEvent;
use App\Models\Listen;
use App\Models\Mention;

class CollectMentions
{
    public function __construct(private BlueskyListener $listener) {}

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
            } elseif ($sensitive && ! $mention->sensitive) {
                $mention->update(['sensitive' => true]);
            }
        }

        return $saved;
    }

    private function isSensitive(Listen $listen, string $text): bool
    {
        if ($listen->life_event === LifeEvent::Loss) {
            return true;
        }

        $haystack = mb_strtolower($text);

        foreach (config('listening.sensitive_phrases') as $phrase) {
            if (str_contains($haystack, mb_strtolower($phrase))) {
                return true;
            }
        }

        return false;
    }
}
