<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactReceived extends Mailable
{
    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $body,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // 「返信」を押すと、お問い合わせをした人に届くようにする
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: '【ポートフォリオレビューサービス】お問い合わせが届きました',
        );
    }

    public function content(): Content
    {
        // 入力された文章がリンクや画像として働かないよう、文字だけのメールにする
        return new Content(text: 'emails.contact_received');
    }
}
