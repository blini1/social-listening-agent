<?php

namespace Tests\Unit;

use App\Enums\LifeEvent;
use App\Listening\SuggestReply;
use App\Models\Listen;
use App\Models\Mention;
use Tests\TestCase;

class SuggestReplyTest extends TestCase
{
    public function test_a_brand_name_is_not_used_as_a_first_name(): void
    {
        $reply = $this->reply(LifeEvent::Baby, 'The Irish Sun', 'We just had a baby');

        $this->assertSame('Congratulations! Wishing you all lots of sleep and happy moments.', $reply);
    }

    public function test_someone_elses_baby_gets_no_reply(): void
    {
        $reply = $this->reply(LifeEvent::Baby, 'Maya Chen', 'My sister just had a baby girl!');

        $this->assertNull($reply);
    }

    public function test_a_wish_about_a_baby_gets_no_reply(): void
    {
        $reply = $this->reply(LifeEvent::Baby, 'Maya Chen', 'If my wife and I had a baby, we would be terrified.');

        $this->assertNull($reply);
    }

    public function test_a_hospital_stay_is_not_treated_as_a_death(): void
    {
        $reply = $this->reply(LifeEvent::Baby, 'EchoSedai', 'she and baby spent a week in hospital', true);

        $this->assertNull($reply);
    }

    public function test_a_death_in_the_post_still_gets_a_condolence(): void
    {
        $reply = $this->reply(LifeEvent::Baby, 'Maya Chen', 'My mom passed away last night.', true);

        $this->assertSame('I\'m so sorry for your loss, Maya. Thinking of you.', $reply);
    }

    public function test_their_own_house_uses_their_first_name(): void
    {
        $reply = $this->reply(LifeEvent::Home, 'Dr. Sam Lee', 'We bought a house today!');

        $this->assertSame('Congratulations on the new place! Enjoy settling in.', $reply);
    }

    private function reply(LifeEvent $event, string $author, string $body, bool $sensitive = false): ?string
    {
        $listen = new Listen([
            'life_event' => $event,
            'keywords' => ['test'],
        ]);
        $mention = new Mention([
            'author_name' => $author,
            'body' => $body,
            'sensitive' => $sensitive,
        ]);

        return (new SuggestReply)->write($listen, $mention);
    }
}
