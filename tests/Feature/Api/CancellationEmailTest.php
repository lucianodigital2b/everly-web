<?php

namespace Tests\Feature\Api;

use App\Mail\CancellationFollowUp;
use App\Models\CancellationEmail;
use App\Models\User;
use App\Services\CancellationEmails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CancellationEmailTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'rc-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.revenuecat.webhook_auth' => self::SECRET]);
        Mail::fake();
    }

    private function webhook(array $event): void
    {
        $this->postJson('/api/webhooks/revenuecat', [
            'api_version' => '1.0',
            'event' => $event + [
                'id' => 'evt-1',
                'type' => 'CANCELLATION',
                'cancel_reason' => 'UNSUBSCRIBE',
                'period_type' => 'TRIAL',
                'environment' => 'PRODUCTION',
                'country_code' => 'BR',
                'product_id' => 'everly_premium_annual',
            ],
        ], ['Authorization' => self::SECRET])->assertOk();
    }

    public function test_a_canceller_gets_the_email_in_portuguese_after_the_delay(): void
    {
        $user = User::factory()->create(['name' => 'ana souza', 'email' => 'ana@example.com']);
        $this->webhook(['app_user_id' => (string) $user->id]);

        $this->artisan('cancellation-emails:send')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(CancellationEmails::DELAY_MINUTES + 1)->minutes();
        $this->artisan('cancellation-emails:send')->assertSuccessful();

        Mail::assertSent(CancellationFollowUp::class, fn (CancellationFollowUp $mail) => $mail->hasTo('ana@example.com')
            && $mail->subjectLine === 'Sobre sua assinatura do Everly'
            && str_starts_with($mail->body, 'Oi Ana,'));
        $this->assertSame('sent', CancellationEmail::first()->status);
    }

    public function test_a_refund_or_a_retried_event_does_not_send_twice(): void
    {
        $user = User::factory()->create();
        $this->webhook(['app_user_id' => (string) $user->id, 'cancel_reason' => 'CUSTOMER_SUPPORT']);
        $this->webhook(['id' => 'evt-2', 'app_user_id' => (string) $user->id]);
        $this->webhook(['id' => 'evt-2', 'app_user_id' => (string) $user->id]);

        $this->assertSame(1, CancellationEmail::count());
    }

    public function test_turning_renewal_back_on_skips_the_pending_email(): void
    {
        $user = User::factory()->create();
        $this->webhook(['app_user_id' => (string) $user->id]);
        $this->webhook(['id' => 'evt-2', 'type' => 'UNCANCELLATION', 'app_user_id' => (string) $user->id]);

        $this->travel(CancellationEmails::DELAY_MINUTES + 1)->minutes();
        $this->artisan('cancellation-emails:send');

        Mail::assertNothingSent();
    }

    public function test_a_mail_failure_is_retried_from_the_table(): void
    {
        $user = User::factory()->create();
        $this->webhook(['app_user_id' => (string) $user->id, 'country_code' => 'US']);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('smtp down'));

        $this->travel(CancellationEmails::DELAY_MINUTES + 1)->minutes();
        $this->artisan('cancellation-emails:send');

        $row = CancellationEmail::first();
        $this->assertSame(['pending', 1, 'en'], [$row->status, $row->attempts, $row->language]);
    }
}
