<?php

namespace App\Listening;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class BlueskyListener
{
    /**
     * @param  list<string>  $keywords
     * @return list<array{platform: string, external_id: string, author_name: string, author_handle: string, body: string, url: string, posted_at: Carbon|null}>
     *
     * @throws RequestException
     */
    public function search(array $keywords, int $limit = 20, ?CarbonInterface $since = null): array
    {
        $query = collect($keywords)
            ->map(fn (string $keyword): string => '"'.str_replace('"', '', $keyword).'"')
            ->implode(' || ');

        $response = Http::baseUrl('https://api.bsky.app/xrpc')
            ->acceptJson()
            ->timeout(10)
            ->get('app.bsky.feed.searchPosts', array_filter([
                'q' => $query,
                'sort' => 'latest',
                'limit' => $limit,
                'since' => $since?->toIso8601ZuluString(),
            ]))
            ->throw();

        $posts = [];

        foreach ($response->json('posts', []) as $post) {
            if (! is_array($post)) {
                continue;
            }

            $fields = $this->fields($post);

            if ($fields !== null) {
                $posts[] = $fields;
            }
        }

        return $posts;
    }

    /**
     * @param  array<string, mixed>  $post
     * @return array{platform: string, external_id: string, author_name: string, author_handle: string, body: string, url: string, posted_at: Carbon|null}|null
     */
    private function fields(array $post): ?array
    {
        $author = is_array($post['author'] ?? null) ? $post['author'] : [];
        $record = is_array($post['record'] ?? null) ? $post['record'] : [];
        $uri = is_string($post['uri'] ?? null) ? $post['uri'] : '';
        $handle = is_string($author['handle'] ?? null) ? $author['handle'] : '';
        $text = is_string($record['text'] ?? null) ? trim($record['text']) : '';
        $rkey = $this->rkey($uri);

        if ($uri === '' || $handle === '' || $text === '' || $rkey === null) {
            return null;
        }

        $name = is_string($author['displayName'] ?? null) ? trim($author['displayName']) : '';
        $createdAt = is_string($record['createdAt'] ?? null) ? $record['createdAt'] : null;

        return [
            'platform' => 'bluesky',
            'external_id' => $uri,
            'author_name' => $name !== '' ? $name : $handle,
            'author_handle' => $handle,
            'body' => $text,
            'url' => 'https://bsky.app/profile/'.$handle.'/post/'.$rkey,
            'posted_at' => $createdAt !== null ? Carbon::parse($createdAt) : null,
        ];
    }

    private function rkey(string $uri): ?string
    {
        $rkey = basename(str_replace('\\', '/', $uri));

        if ($rkey === '' || $rkey === $uri) {
            return null;
        }

        return $rkey;
    }
}
