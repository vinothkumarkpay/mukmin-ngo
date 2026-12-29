<?php

namespace App\Mail;

use App\Models\SisterhoodRegistration;
use App\Support\SisterhoodCollective;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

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
        if (is_file($certificatePath)) {
            $mail->attach($certificatePath, [
                'as' => SisterhoodCollective::CERTIFICATE_FILENAME,
                'mime' => 'image/png',
            ]);
        }

        return $mail;
    }
}
