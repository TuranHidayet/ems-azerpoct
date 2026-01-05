<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function build()
    {
        $resetLink = url('password-reset?token=' . $this->token);

        return $this->subject('Şifrə sıfırlama')
            ->html("
                        <p>Salam,</p>
                        <p>Şifrə sıfırlama üçün link:</p>
                        <p><a href='{$resetLink}'>Şifrəni yenilə</a></p>
                        <p>Əgər siz bunu etməmisinizsə, zəhmət olmasa bunu nəzərə almayın.</p>
                    ");
    }
}
