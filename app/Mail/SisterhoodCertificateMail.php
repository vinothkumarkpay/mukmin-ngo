<?php

namespace App\Mail;

use App\Models\SisterhoodRegistration;
use App\Support\SisterhoodCollective;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SisterhoodCertificateMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject = SisterhoodCollective::CERTIFICATE_EMAIL_SUBJECT;

    public SisterhoodRegistration $registration;

    public function __construct(SisterhoodRegistration $registration)
    {
        $this->registration = $registration;
    }

    public function build()
    {
        $mail = $this->from(
            config('mail.from.address'),
            config('mail.from.name')
        )
            ->subject($this->subject)
            ->view('emails.sisterhood_certificate')
            ->text('emails.sisterhood_certificate_text');

        $certificatePath = SisterhoodCollective::certificatePath();
        $attached = false;
        if (is_file($certificatePath)) {
            $mail->attach($certificatePath, [
                'as' => SisterhoodCollective::CERTIFICATE_FILENAME,
                'mime' => 'image/png',
            ]);
            $attached = true;
        }

        try {
            Log::channel('sisterhood_certificate')->info('Certificate email message built', [
                'registration_id' => $this->registration->id,
                'subject' => $this->subject,
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
                'attachment_added' => $attached,
                'attachment_name' => SisterhoodCollective::CERTIFICATE_FILENAME,
            ]);
        } catch (\Throwable $e) {
            // Ignore logging failures while building the message.
        }

        return $mail;
    }
}
