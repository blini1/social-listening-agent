<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_front_page_sends_a_guest_to_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_the_front_page_sends_a_signed_in_user_to_listening(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertRedirect(route('listening.index'));
    }
}
