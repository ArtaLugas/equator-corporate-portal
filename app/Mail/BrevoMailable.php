<?php

namespace App\Mail;

use App\Services\BrevoMailConfigurator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Base for every transactional mail: queued (3 tries, 30s backoff) and delivered
 * through the CMS-configured Brevo mailer.
 *
 * The mailer is resolved in build(), which Laravel runs from
 * prepareMailableForDelivery() immediately BEFORE it picks the transport — so
 * the SMTP credentials BrevoMailConfigurator writes into the runtime config are
 * in place inside the queue worker, not only in the request that queued the mail.
 *
 * A final failure is recorded in `failed_jobs` (surfaced by the dashboard health
 * card) and reported by the queue worker's exception handler — no per-mail
 * failed() logging needed.
 */
abstract class BrevoMailable extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function build(): self
    {
        return $this->mailer(BrevoMailConfigurator::resolveMailer());
    }
}
