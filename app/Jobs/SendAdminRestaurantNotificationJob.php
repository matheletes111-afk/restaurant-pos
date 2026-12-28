<?php

namespace App\Jobs;

use App\Mail\AdminRestaurantNotificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAdminRestaurantNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public array $payload;

    /**
     * Number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * Seconds to wait before retrying.
     */
    public $backoff = 60;

    /**
     * Job timeout in seconds.
     */
    public $timeout = 60;

    public function __construct(array $payload)
    {
        $this->payload = $payload;
        $this->onConnection(config('queue.default') === 'sync' ? 'database' : config('queue.default'));
    }

    public function handle(): void
    {
        $email = trim((string) ($this->payload['email'] ?? ''));
        $restaurantId = $this->payload['restaurant_id'] ?? null;
        $restaurantName = $this->payload['restaurant_name'] ?? 'Unknown Restaurant';
        $subject = $this->payload['subject'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::channel('admin_notifications')->warning('Skipped invalid email', [
                'restaurant_id' => $restaurantId,
                'restaurant_name' => $restaurantName,
                'email' => $email,
                'subject' => $subject,
            ]);
            return;
        }

        try {
            Mail::to($email)->send(new AdminRestaurantNotificationMail($this->payload));

            Log::channel('admin_notifications')->info('Notification email sent', [
                'restaurant_id' => $restaurantId,
                'restaurant_name' => $restaurantName,
                'email' => $email,
                'template' => $this->payload['template'] ?? 'classic',
                'subject' => $subject,
            ]);
        } catch (\Throwable $e) {
            Log::channel('admin_notifications')->error('Failed to send notification email', [
                'restaurant_id' => $restaurantId,
                'restaurant_name' => $restaurantName,
                'email' => $email,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::channel('admin_notifications')->error('Notification queue job exhausted retries', [
            'restaurant_id' => $this->payload['restaurant_id'] ?? null,
            'restaurant_name' => $this->payload['restaurant_name'] ?? null,
            'email' => $this->payload['email'] ?? null,
            'subject' => $this->payload['subject'] ?? null,
            'error' => $exception->getMessage(),
        ]);
    }
}
