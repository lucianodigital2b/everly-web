<?php

namespace App\Services;

use App\Mail\CancellationFollowUp;
use App\Models\CancellationEmail;
use App\Models\User;
use App\Support\CancellationEmailCopy;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * "Why did you cancel?" by email, for cancellers who have an account.
 *
 * Anonymous customers have no address: RevenueCat's events carry only the app
 * user id, which is an account id once the app has called Purchases.logIn.
 * The webhook records a row; `cancellation-emails:send` (every five minutes)
 * sends what is due, so a mail failure is retried from the table.
 */
class CancellationEmails
{
    public const DELAY_MINUTES = 15;

    public const MAX_ATTEMPTS = 3;

    /** One email per person in this window, however many times they cancel. */
    public const RESEND_AFTER_DAYS = 60;

    /** @param  array<string, mixed>  $event */
    public function record(array $event): ?CancellationEmail
    {
        $eventId = (string) ($event['id'] ?? '');
        if ($eventId === '' || ($event['environment'] ?? null) === 'SANDBOX') {
            return null;
        }

        $user = $this->user($event);
        if (! $user || ! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return CancellationEmail::firstOrCreate(['rc_event_id' => $eventId], [
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'language' => $this->language($user, $event),
            'period_type' => $event['period_type'] ?? null,
            'product_id' => $event['product_id'] ?? null,
            'status' => 'pending',
            'send_after' => now()->addMinutes(self::DELAY_MINUTES),
        ]);
    }

    /**
     * They turned auto-renew back on before the email went out.
     *
     * @param  array<string, mixed>  $event
     */
    public function cancelPending(array $event): void
    {
        $user = $this->user($event);
        if (! $user) {
            return;
        }

        CancellationEmail::where('user_id', $user->id)
            ->where('status', 'pending')
            ->update(['status' => 'skipped', 'error' => 'uncancelled']);
    }

    public function sendDue(): int
    {
        // Until real SMTP is configured, keep the rows pending: the log mailer
        // would "send" them into a file and mark them done.
        if (app()->environment('production') && in_array(config('mail.default'), ['log', 'array'], true)) {
            return 0;
        }

        $sent = 0;
        $due = CancellationEmail::where('status', 'pending')
            ->where('send_after', '<=', now())
            ->orderBy('id')
            ->limit(50)
            ->get();

        foreach ($due as $row) {
            $recent = CancellationEmail::where('user_id', $row->user_id)
                ->where('status', 'sent')
                ->where('sent_at', '>=', now()->subDays(self::RESEND_AFTER_DAYS))
                ->exists();
            if ($recent) {
                $row->update(['status' => 'skipped', 'error' => 'emailed recently']);

                continue;
            }

            [$subject, $body] = CancellationEmailCopy::render($row->language, $row->name, $row->period_type === 'TRIAL');

            try {
                Mail::to($row->email)->send(new CancellationFollowUp($subject, $body));
                $row->update(['status' => 'sent', 'sent_at' => now(), 'attempts' => $row->attempts + 1, 'error' => null]);
                $sent++;
            } catch (Throwable $e) {
                $attempts = $row->attempts + 1;
                $row->update([
                    'attempts' => $attempts,
                    'status' => $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'pending',
                    'send_after' => now()->addMinutes(10),
                    'error' => mb_substr($e->getMessage(), 0, 1000),
                ]);
                Log::warning('[CancellationEmail] send failed', ['id' => $row->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    /**
     * The account behind any of the ids the customer has gone by.
     *
     * @param  array<string, mixed>  $event
     */
    private function user(array $event): ?User
    {
        $ids = collect([$event['app_user_id'] ?? null, $event['original_app_user_id'] ?? null])
            ->merge((array) ($event['aliases'] ?? []))
            ->filter(fn ($id) => is_string($id) && ctype_digit($id))
            ->unique()
            ->values();

        return $ids->isEmpty() ? null : User::whereIn('id', $ids)->first();
    }

    /**
     * Everly keeps no language per account: the store country decides.
     *
     * @param  array<string, mixed>  $event
     */
    private function language(User $user, array $event): string
    {
        return CancellationEmailCopy::fromCountry($event['country_code'] ?? null)
            ?? CancellationEmailCopy::fallback();
    }
}
