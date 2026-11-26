<?php

namespace App\Listening;

use App\Enums\LifeEvent;
use App\Models\Listen;
use App\Models\Mention;

class SuggestReply
{
    public function write(Listen $listen, Mention $mention): ?string
    {
        $name = $this->name($mention->author_name);

        if ($listen->life_event === LifeEvent::Loss || $this->mentionsADeath($mention->body)) {
            if ($name === 'there') {
                return 'I\'m so sorry for your loss. Thinking of you.';
            }

            return 'I\'m so sorry for your loss, '.$name.'. Thinking of you.';
        }

        if ($mention->sensitive) {
            return null;
        }

        $event = $listen->life_event;

        if (! $event instanceof LifeEvent || ! $this->happened($mention->body, $event)) {
            return null;
        }

        $lines = [
            LifeEvent::Baby->value => [
                'Congratulations! Wishing you all lots of sleep and happy moments.',
                'Congratulations, %s! Wishing you all lots of sleep and happy moments.',
            ],
            LifeEvent::Home->value => [
                'Congratulations on the new place! Enjoy settling in.',
                'Congratulations on the new place, %s! Enjoy settling in.',
            ],
            LifeEvent::Business->value => [
                'Congratulations on the new business! Wishing you a strong start.',
                'Congratulations on the new business, %s! Wishing you a strong start.',
            ],
        ][$event->value];

        if ($name === 'there') {
            return $lines[0];
        }

        return sprintf($lines[1], $name);
    }

    private function mentionsADeath(string $text): bool
    {
        $text = mb_strtolower($text);

        foreach (config('listening.loss_phrases') as $phrase) {
            if (str_contains($text, mb_strtolower($phrase))) {
                return true;
            }
        }

        return false;
    }

    private function happened(string $text, LifeEvent $event): bool
    {
        $text = mb_strtolower($text);

        foreach ($this->phrases($event) as $phrase) {
            $position = mb_strpos($text, $phrase);

            if ($position === false) {
                continue;
            }

            $sentenceStart = mb_strrpos(mb_substr($text, 0, $position), '.') ?: 0;
            $before = mb_substr($text, $sentenceStart, $position - $sentenceStart);

            if (preg_match('/\b(if|wish|would|when)\b/u', $before)) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function phrases(LifeEvent $event): array
    {
        return match ($event) {
            LifeEvent::Baby => [
                'we just had a baby',
                'i just had a baby',
                'i had just had a baby',
                'we had a baby',
                'i had a baby',
                'our baby',
                'our newborn',
                'my newborn',
            ],
            LifeEvent::Home => [
                'we bought a house',
                'i bought a house',
                'our first home',
                'my first home',
            ],
            LifeEvent::Business => [
                'started my business',
                'i opened my shop',
                'we opened our shop',
            ],
            LifeEvent::Loss => [],
        };
    }

    private function name(string $authorName): string
    {
        $first = strtok(trim($authorName), ' ');

        if (! is_string($first) || ! preg_match('/^\p{Lu}\p{Ll}+$/u', $first) || in_array($first, ['The', 'Mr', 'Mrs', 'Ms'], true)) {
            return 'there';
        }

        return $first;
    }
}
