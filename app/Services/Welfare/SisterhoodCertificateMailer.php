<?php

namespace App\Services\Welfare;

use App\Mail\SisterhoodCertificateMail;
use App\Models\SisterhoodRegistration;
use App\Support\SisterhoodCollective;
use Illuminate\Support\Facades\Mail;

class SisterhoodCertificateMailer
{
    public function send(SisterhoodRegistration $registration): void
    {
        if (! $registration->isPaid()) {
            throw new \RuntimeException('The certificate email can only be sent for a paid registration.');
        }

        $email = trim((string) $registration->email);
        if ($email === '') {
            throw new \RuntimeException('This registration has no email address.');
        }

        if (! SisterhoodCollective::certificateAvailable()) {
            throw new \RuntimeException('The Sisterhood certificate image is missing. Place it at public/' . SisterhoodCollective::CERTIFICATE_RELATIVE . '.');
        }

        Mail::to(SisterhoodCollective::certificateEmailRecipient($email))->send(new SisterhoodCertificateMail($registration));

        $registration->certificate_emailed_at = now();
        $registration->save();
    }
}
