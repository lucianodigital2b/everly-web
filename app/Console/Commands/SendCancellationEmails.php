<?php

namespace App\Console\Commands;

use App\Mail\CancellationFollowUp;
use App\Services\CancellationEmails;
use App\Support\CancellationEmailCopy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendCancellationEmails extends Command
{
    protected $signature = 'cancellation-emails:send
        {--test= : Send a sample to this address instead}
        {--lang=pt : Language of the sample}
        {--paid : Sample for a paid subscription instead of a trial}';

    protected $description = 'Send the due "why did you cancel?" emails';

    public function handle(CancellationEmails $emails): int
    {
        if ($to = $this->option('test')) {
            [$subject, $body] = CancellationEmailCopy::render((string) $this->option('lang'), 'Teste', ! $this->option('paid'));
            Mail::to($to)->send(new CancellationFollowUp($subject, $body));
            $this->info("Sample sent to {$to}");

            return self::SUCCESS;
        }

        $sent = $emails->sendDue();
        if ($sent > 0) {
            $this->info("{$sent} sent");
        }

        return self::SUCCESS;
    }
}
