<?php

namespace App\Mail;

use App\Enums\OtpPurpose;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public int $ttlMinutes,
        public OtpPurpose $purpose = OtpPurpose::VerifyEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->purpose === OtpPurpose::ChangePassword ? 'Mã xác nhận đổi mật khẩu' : 'Mã xác minh của bạn');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.otp');
    }
}
