<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminRestaurantNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $subjectLine;
    public string $messageBody;
    public string $templateName;
    public string $restaurantName;
    public string $recipientEmail;
    public ?string $imageUrl;
    public string $logoUrl;
    public string $supportEmail;

    public function __construct(array $payload)
    {
        $this->subjectLine = (string) ($payload['subject'] ?? 'Notification from Bill&Bite');
        $this->messageBody = (string) ($payload['message'] ?? '');
        $this->templateName = in_array($payload['template'] ?? 'classic', ['classic', 'modern'], true)
            ? $payload['template']
            : 'classic';
        $this->restaurantName = (string) ($payload['restaurant_name'] ?? 'Partner');
        $this->recipientEmail = (string) ($payload['email'] ?? '');
        $this->imageUrl = !empty($payload['image_url']) ? (string) $payload['image_url'] : null;
        $this->logoUrl = asset('logo.png');
        $this->supportEmail = 'info@billnbite.com';
    }

    public function build()
    {
        $view = $this->templateName === 'modern'
            ? 'emails.admin_notification_modern'
            : 'emails.admin_notification_classic';

        return $this->subject($this->subjectLine)
            ->view($view)
            ->with([
                'subjectLine' => $this->subjectLine,
                'messageBody' => $this->messageBody,
                'restaurantName' => $this->restaurantName,
                'recipientEmail' => $this->recipientEmail,
                'imageUrl' => $this->imageUrl,
                'logoUrl' => $this->logoUrl,
                'supportEmail' => $this->supportEmail,
            ]);
    }
}
