<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Hindi kailangan ng built assets (npm run build) para sa mga page test dito
        $this->withoutVite();
    }

    public function test_the_about_page_is_public_and_shows_the_team(): void
    {
        $this->get('/about')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('about')
                ->where('course', config('team.course'))
                ->has('members', count(config('team.members')))
                ->where('members.0.name', config('team.members.0.name'))
            );
    }

    public function test_logged_in_users_can_open_it_too(): void
    {
        $this->actingAs(User::factory()->make());

        $this->get('/about')->assertOk();
    }

    public function test_the_team_has_four_members_with_every_detail_filled(): void
    {
        $members = config('team.members');

        $this->assertCount(4, $members);

        foreach ($members as $member) {
            foreach (['name', 'photo', 'role', 'details'] as $field) {
                $this->assertNotEmpty($member[$field] ?? null, "A member has no {$field}.");
            }
        }
    }

    public function test_photos_are_plain_webp_filenames(): void
    {
        foreach (config('team.members') as $member) {
            // WebP lang at filename lang (walang folder o ../), kasi dito hinuhugot ang image path
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+\.webp$/', $member['photo']);
        }
    }

    public function test_the_page_cannot_be_changed_from_outside(): void
    {
        $this->post('/about', ['members' => []])->assertStatus(405);
        $this->put('/about')->assertStatus(405);
        $this->patch('/about')->assertStatus(405);
        $this->delete('/about')->assertStatus(405);
    }
}