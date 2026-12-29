<?php

namespace App\Services\Welfare;

use App\Mail\SisterhoodCertificateMail;
use App\Models\SisterhoodRegistration;
use App\Support\SisterhoodCollective;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SisterhoodCertificateMailer
{
    public function send(SisterhoodRegistration $registration): void
    {
        $participantEmail = trim((string) $registration->email);
        $recipient = SisterhoodCollective::certificateEmailRecipient($participantEmail);
        $certificatePath = SisterhoodCollective::certificatePath();
        $smtp = config('mail.mailers.smtp', []);

        $this->log('info', 'Certificate email send started', [
            'registration_id' => $registration->id,
            'participant_name' => $registration->full_name,
            'participant_email' => $participantEmail,
            'recipient' => $recipient,
            'payment_status' => $registration->payment_status,
            'paid_at' => optional($registration->paid_at)->toDateTimeString(),
            'mailer' => config('mail.default'),
            'smtp_host' => $smtp['host'] ?? null,
            'smtp_port' => $smtp['port'] ?? null,
            'smtp_encryption' => $smtp['encryption'] ?? null,
            'smtp_username' => $smtp['username'] ?? null,
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
            'certificate_path' => $certificatePath,
            'certificate_exists' => is_file($certificatePath),
            'certificate_bytes' => is_file($certificatePath) ? filesize($certificatePath) : null,
        ]);

        try {
            if (! $registration->isPaid()) {
                throw new \RuntimeException('The certificate email can only be sent for a paid registration.');
            }

            if ($participantEmail === '') {
                throw new \RuntimeException('This registration has no email address.');
            }

            if (! SisterhoodCollective::certificateAvailable()) {
                throw new \RuntimeException('The Sisterhood certificate image is missing. Place it at public/' . SisterhoodCollective::CERTIFICATE_RELATIVE . '.');
            }

            Mail::to($recipient)->send(new SisterhoodCertificateMail($registration));

            $failures = Mail::failures();
            if (! empty($failures)) {
                throw new \RuntimeException('Mail transport rejected recipient(s): ' . implode(', ', $failures));
            }

            $registration->certificate_emailed_at = now();
            $registration->save();

            $this->log('info', 'Certificate email send finished', [
                'registration_id' => $registration->id,
                'recipient' => $recipient,
                'certificate_emailed_at' => optional($registration->certificate_emailed_at)->toDateTimeString(),
                'mail_failures' => $failures,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', 'Certificate email send failed', [
                'registration_id' => $registration->id,
                'recipient' => $recipient,
                'exception' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function log(string $level, string $message, array $context = []): void
    {
        try {
            Log::channel('sisterhood_certificate')->{$level}($message, $context);
        } catch (\Throwable $e) {
            // Keep the send path working even if the dedicated log file cannot be written.
        }

        try {
            Log::{$level}('Sisterhood certificate: ' . $message, $context);
        } catch (\Throwable $e) {
            // Ignore default-channel logging failures.
        }
    }
}
