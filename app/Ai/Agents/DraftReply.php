<?php

namespace App\Ai\Agents;

use App\Enums\LifeEvent;
use App\Models\Listen;
use App\Models\Mention;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class DraftReply implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): string
    {
        return <<<'TEXT'
        Reply to one public post, or return an empty reply.

        Reply only when the post is that person's own news, told in their own words. Skip headlines, brands, and someone else's news. Skip a wish or a guess, including if, wish, would, almost, and when.

        A new baby, a new home, or a new business gets a short congratulations that fits the words they used. Two posts about the same event should not get the same sentence.

        Write a condolence only when the post itself says someone died, such as lost my mom, lost my dad, passed away, or funeral. A hospital stay gets no "sorry for your loss."

        Use a first name only when the first word is a normal name. Otherwise leave the name out.

        Stay under 280 characters. Return the reply only. If no reply fits, return an empty reply.
        TEXT;
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'reply' => $schema->string()->max(280)->nullable()->required(),
        ];
    }

    public function draft(Listen $listen, Mention $mention): ?string
    {
        $response = $this->prompt($this->message($listen, $mention), timeout: 10);

        $reply = $response['reply'] ?? null;

        if (! is_string($reply)) {
            return null;
        }

        $reply = trim($reply);

        if ($reply === '') {
            return null;
        }

        return mb_substr($reply, 0, 280);
    }

    private function message(Listen $listen, Mention $mention): string
    {
        $event = $listen->life_event instanceof LifeEvent ? $listen->life_event->label() : '';

        return implode("\n", [
            'Author: '.$mention->author_name,
            'Life event: '.$event,
            'Sensitive: '.($mention->sensitive ? 'yes' : 'no'),
            'Post: '.$mention->body,
        ]);
    }
}
