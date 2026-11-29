<?php

namespace App\Listening;

use App\Ai\Agents\DraftReply;
use App\Enums\LifeEvent;
use App\Models\Listen;
use App\Models\Mention;
use Throwable;

class SuggestReply
{
    public function write(Listen $listen, Mention $mention, bool $draft = true): Reply
    {
        if ($draft && filled(config('services.openai.key'))) {
            try {
                return app(DraftReply::class)->draft($listen, $mention);
            } catch (Throwable) {
            }
        }

        return new Reply($this->line($listen, $mention));
    }

    private function line(Listen $listen, Mention $mention): ?string
    {
        $text = mb_strtolower($mention->body);
        $event = $this->event($listen, $text);

        if ($event === null || ($event !== LifeEvent::Loss && $mention->sensitive)) {
            return null;
        }

        $variants = $this->variants($event);
        $name = $event === LifeEvent::Business ? null : $this->name($mention->author_name);

        return sprintf($variants[$mention->id % count($variants)], $name === null ? '' : ', '.$name);
    }

    private function event(Listen $listen, string $text): ?LifeEvent
    {
        if ($listen->life_event === LifeEvent::Loss || $this->says($text, LifeEvent::Loss)) {
            return $this->joking($text) ? null : LifeEvent::Loss;
        }

        $events = $listen->life_event instanceof LifeEvent
            ? [$listen->life_event]
            : [LifeEvent::Baby, LifeEvent::Home, LifeEvent::Business];

        foreach ($events as $event) {
            if ($this->says($text, $event)) {
                return $event;
            }
        }

        return null;
    }

    private function says(string $text, LifeEvent $event): bool
    {
        $possessive = $event === LifeEvent::Loss ? '(?![\'’]s)' : '';

        foreach (config('listening.reply_phrases.'.$event->value) as $phrase) {
            preg_match_all('/\b'.preg_quote($phrase, '/').'\b'.$possessive.'/u', $text, $matches, PREG_OFFSET_CAPTURE);

            foreach ($matches[0] as [$found, $offset]) {
                if (! $this->hedged($text, $offset, strlen($found))) {
                    return true;
                }
            }
        }

        return false;
    }

    private function hedged(string $text, int $offset, int $length): bool
    {
        $sentence = (string) preg_replace('/^.*[.!?\n]/su', '', substr($text, 0, $offset));
        $after = substr($text, $offset + $length);

        return preg_match('/\b(if|wish|would|when|almost|hope|hoping|trying|someday|can[\'’]?t wait)\b/u', $sentence) === 1
            || preg_match('/^\s+(shower|is due|due)\b/u', $after) === 1;
    }

    private function joking(string $text): bool
    {
        return preg_match('/\b(lol|lmao|haha\w*)\b|😂|🤣/u', $text) === 1;
    }

    /**
     * @return list<string>
     */
    private function variants(LifeEvent $event): array
    {
        return match ($event) {
            LifeEvent::Baby => [
                'Congratulations%s! Wishing you all lots of sleep and happy moments.',
                'Congratulations%s! Welcome to the world, little one.',
                'Congratulations%s! Enjoy every sleepy, cuddly minute.',
                'Congratulations%s! How are the first days going?',
            ],
            LifeEvent::Home => [
                'Congratulations on the new place%s! Enjoy settling in.',
                'Congratulations%s! Wishing you many happy years in your new home.',
                'Congratulations on the new home%s! Has it started to feel like yours yet?',
            ],
            LifeEvent::Business => [
                'Congratulations on the new business! Wishing you a strong start.',
                'Congratulations on taking the leap! Wishing you a great first year.',
                'Congratulations on the launch! What made you decide to go for it?',
            ],
            LifeEvent::Loss => [
                'I\'m so sorry for your loss%s. Thinking of you.',
            ],
        };
    }

    private function name(string $authorName): ?string
    {
        $first = strtok(trim($authorName), ' ');

        if (! is_string($first) || ! preg_match('/^\p{Lu}\p{Ll}+$/u', $first) || in_array($first, ['The', 'Mr', 'Mrs', 'Ms'], true)) {
            return null;
        }

        return $first;
    }
}
