<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_upsert_an_invitation(): void
    {
        $this->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '2027-06-12',
            'date_estimated' => false,
            'color_hex' => '#7A1F2B',
            'footer' => null,
            'locale' => 'en',
        ])->assertUnauthorized();
    }

    public function test_upsert_creates_an_invitation_and_returns_token_and_absolute_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '2027-06-12',
            'date_estimated' => false,
            'color_hex' => '#7A1F2B',
            'footer' => 'Black tie',
            'locale' => 'en',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'url']);

        $token = $response->json('token');
        $this->assertIsString($token);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $token);
        $this->assertStringContainsString("/c/{$token}", $response->json('url'));

        $this->assertDatabaseHas('invitations', [
            'user_id' => $user->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'color_hex' => '#7A1F2B',
        ]);
        $this->assertSame('2027-06-12', Invitation::sole()->wedding_date?->toDateString());
    }

    public function test_second_upsert_updates_same_row_and_keeps_token(): void
    {
        $user = User::factory()->create();

        $firstToken = $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '2027-06-12',
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'en',
        ])->json('token');

        $secondToken = $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '2028-10-08',
            'date_estimated' => false,
            'color_hex' => '#2F6F57',
            'footer' => 'Garden party',
            'locale' => 'pt',
        ])->json('token');

        $this->assertSame($firstToken, $secondToken);
        $this->assertDatabaseCount('invitations', 1);
        $this->assertDatabaseHas('invitations', [
            'user_id' => $user->id,
            'token' => $firstToken,
            'locale' => 'pt',
        ]);
        $this->assertSame('2028-10-08', Invitation::sole()->wedding_date?->toDateString());
    }

    public function test_validation_rejects_missing_partner_a_bad_color_and_bad_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => '',
            'partner_b' => 'Daniel',
        ])->assertUnprocessable()->assertJsonValidationErrors('partner_a');

        $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'color_hex' => 'red',
        ])->assertUnprocessable()->assertJsonValidationErrors('color_hex');

        $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '12/06/2027',
        ])->assertUnprocessable()->assertJsonValidationErrors('wedding_date');
    }

    public function test_invitation_page_shows_names_and_localized_pt_date(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '2027-06-12',
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'pt',
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertSee('Sofia')
            ->assertSee('Daniel')
            ->assertSee('12 de junho de 2027');
    }

    public function test_estimated_date_shows_only_month_and_year(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => '2027-06-12',
            'date_estimated' => true,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'en',
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertSee('June 2027')
            ->assertDontSee('Saturday, June 12, 2027');
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->get('/c/doesnotexist')->assertNotFound();
    }

    public function test_views_are_incremented_without_touching_updated_at(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'en',
        ]);

        $originalUpdatedAt = $invitation->updated_at->toDateTimeString();

        $this->get('/c/'.$invitation->token)->assertOk();

        $invitation->refresh();

        $this->assertSame(1, $invitation->views);
        $this->assertSame($originalUpdatedAt, $invitation->updated_at->toDateTimeString());
    }

    public function test_names_are_escaped_in_html(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => '<script>alert(1)</script>',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'en',
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_theme_derived_from_burgundy_color_hex(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => '#7E2F3E',
            'footer' => null,
            'locale' => 'en',
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertSee('env_burgundy.webp', false);
    }

    public function test_explicit_theme_column_wins_over_color_map(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => '#7E2F3E', // maps to burgundy normally
            'footer' => null,
            'locale' => 'en',
            'theme' => 'rose',
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertSee('hero_rose.webp', false)
            ->assertDontSee('env_burgundy.webp', false);
    }

    public function test_query_param_theme_ivory_override_works(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => '#7E2F3E', // maps to burgundy
            'footer' => null,
            'locale' => 'en',
        ]);

        $this->get('/c/'.$invitation->token.'?theme=ivory')
            ->assertOk()
            ->assertSee('hero_ivory.webp', false)
            ->assertDontSee('env_burgundy.webp', false);
    }

    public function test_details_render_schedule_venue_and_maps_button(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'en',
            'details' => [
                'schedule' => [
                    ['time' => '16:00', 'label' => 'Cerimônia'],
                    ['time' => '18:30', 'label' => 'Recepção'],
                ],
                'venue' => [
                    'name' => 'Villa Aurora',
                    'address' => 'Rua das Flores, 123',
                    'maps_url' => 'https://maps.example.com/villa',
                ],
            ],
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertSee('Cerimônia')
            ->assertSee('Villa Aurora')
            ->assertSee('Open in Maps');
    }

    public function test_api_accepts_valid_details_and_theme(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'theme' => 'rose',
            'details' => [
                'schedule' => [
                    ['time' => '16:00', 'label' => 'Cerimônia'],
                ],
                'venue' => [
                    'name' => 'Villa',
                    'address' => 'Street',
                    'maps_url' => 'https://maps.example.com/villa',
                ],
                'dress_code' => 'Black tie',
                'gifts' => 'Sua presença é o melhor presente',
                'rsvp_url' => 'https://rsvp.example.com',
            ],
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'url']);

        $invitation = Invitation::first();
        $this->assertSame('rose', $invitation->theme);
        $this->assertSame('Cerimônia', $invitation->details['schedule'][0]['label']);
        $this->assertSame('https://maps.example.com/villa', $invitation->details['venue']['maps_url']);
    }

    public function test_api_rejects_invalid_theme_and_non_https_maps_url(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'theme' => 'purple',
        ])->assertUnprocessable()->assertJsonValidationErrors('theme');

        $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'details' => [
                'venue' => [
                    'maps_url' => 'http://maps.example.com',
                ],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('details.venue.maps_url');
    }
    public function test_ruby_theme_renders_the_theatre_page_with_pt_strings(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => '<b>Daniel</b>',
            'wedding_date' => '2027-08-14',
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'pt',
            'theme' => 'ruby',
        ]);

        $this->get('/c/'.$invitation->token)
            ->assertOk()
            ->assertSee('invite/ruby/couple_loop.mp4', false)
            ->assertSee('invite/ruby/three.module.min.js', false)
            ->assertSee('Toque para abrir a cortina')
            ->assertSee('Queridos familiares e amigos')
            ->assertSee('2027-08-14', false)
            ->assertDontSee('<b>Daniel</b>', false)
            ->assertDontSee('env_rose.webp', false);
    }

    public function test_query_param_theme_ruby_preview_works(): void
    {
        $invitation = Invitation::create([
            'user_id' => User::factory()->create()->id,
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'wedding_date' => null,
            'date_estimated' => false,
            'color_hex' => null,
            'footer' => null,
            'locale' => 'en',
        ]);

        $this->get('/c/'.$invitation->token.'?theme=ruby')
            ->assertOk()
            ->assertSee('Tap to open the curtain')
            ->assertSee('Dear family and friends');
    }

    public function test_api_accepts_ruby_theme(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->putJson('/api/invitation', [
            'partner_a' => 'Sofia',
            'partner_b' => 'Daniel',
            'theme' => 'ruby',
        ])->assertOk();

        $this->assertSame('ruby', Invitation::where('user_id', $user->id)->value('theme'));
    }
}
