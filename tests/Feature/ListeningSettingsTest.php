<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListeningSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_settings_page_shows_the_saved_settings(): void
    {
        $user = User::factory()->create([
            'draft_replies' => false,
            'search_limit' => 10,
            'search_days' => 3,
        ]);

        $this->actingAs($user)
            ->get(route('listening-settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Listening')
                ->where('settings.draft_replies', false)
                ->where('settings.search_limit', 10)
                ->where('settings.search_days', 3));
    }

    public function test_the_settings_can_be_saved(): void
    {
        $user = User::factory()->create(['search_days' => 30]);

        $this->actingAs($user)
            ->patch(route('listening-settings.update'), [
                'draft_replies' => '0',
                'search_limit' => '5',
                'search_days' => '',
            ])
            ->assertRedirect(route('listening-settings.edit'));

        $user->refresh();

        $this->assertFalse($user->draft_replies);
        $this->assertSame(5, $user->search_limit);
        $this->assertNull($user->search_days);
    }

    public function test_only_the_offered_post_limits_are_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch(route('listening-settings.update'), [
                'draft_replies' => '1',
                'search_limit' => '500',
                'search_days' => '7',
            ])
            ->assertSessionHasErrors('search_limit');
    }
}
