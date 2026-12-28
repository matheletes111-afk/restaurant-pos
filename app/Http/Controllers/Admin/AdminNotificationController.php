<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAdminRestaurantNotificationJob;
use App\Models\RestaurantMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminNotificationController extends Controller
{
    public function index()
    {
        $restaurants = RestaurantMaster::where('status', '!=', 'D')
            ->with('owner:id,name,email')
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($restaurant) {
                $email = trim((string) ($restaurant->owner?->email ?? ''));
                $isValid = !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);

                return [
                    'id' => $restaurant->id,
                    'name' => $restaurant->name,
                    'region' => $restaurant->region ?? 'IND',
                    'email' => $email,
                    'owner_name' => $restaurant->owner?->name ?? '',
                    'has_valid_email' => $isValid,
                ];
            });

        $validEmailCount = $restaurants->where('has_valid_email', true)->count();
        $supportEmail = 'info@billnbite.com';

        $recentLogs = [];
        $logPath = storage_path('logs/admin_notifications.log');
        if (File::exists($logPath)) {
            $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($lines)) {
                $recentLogs = array_reverse(array_slice($lines, -30));
            }
        }

        return view('admin.notifications.index', compact(
            'restaurants',
            'validEmailCount',
            'supportEmail',
            'recentLogs'
        ));
    }

    public function send(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:3',
            'template' => 'required|in:classic,modern',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096',
            'restaurant_ids' => 'required|array|min:1',
            'restaurant_ids.*' => 'integer|exists:restaurant_master,id',
        ], [
            'subject.required' => 'Please enter an email subject.',
            'message.required' => 'Please enter an email message.',
            'template.required' => 'Please select an email template.',
            'restaurant_ids.required' => 'Please select at least one restaurant.',
            'restaurant_ids.min' => 'Please select at least one restaurant.',
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            try {
                $uploadDir = public_path('uploads/admin_notifications');
                if (!File::isDirectory($uploadDir)) {
                    File::makeDirectory($uploadDir, 0755, true);
                }
                $file = $request->file('image');
                $filename = 'notif_' . date('Ymd_His') . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
                $file->move($uploadDir, $filename);
                $imageUrl = asset('uploads/admin_notifications/' . $filename);
            } catch (\Throwable $e) {
                Log::channel('admin_notifications')->error('Failed to upload notification image', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $selectedIds = array_values(array_unique(array_map('intval', $request->restaurant_ids)));
        $queuedCount = 0;
        $skippedCount = 0;

        // Process in chunks of 100 so 500+ restaurants scale cleanly without memory spikes
        foreach (array_chunk($selectedIds, 100) as $chunkIds) {
            $restaurants = RestaurantMaster::where('status', '!=', 'D')
                ->whereIn('id', $chunkIds)
                ->with('owner:id,name,email')
                ->get();

            foreach ($restaurants as $restaurant) {
                $email = trim((string) ($restaurant->owner?->email ?? ''));
                if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skippedCount++;
                    Log::channel('admin_notifications')->warning('Skipped restaurant without valid email', [
                        'restaurant_id' => $restaurant->id,
                        'restaurant_name' => $restaurant->name,
                        'email' => $email,
                    ]);
                    continue;
                }

                $payload = [
                    'restaurant_id' => $restaurant->id,
                    'restaurant_name' => $restaurant->name,
                    'email' => $email,
                    'subject' => $request->subject,
                    'message' => $request->message,
                    'template' => $request->template,
                    'image_url' => $imageUrl,
                ];

                try {
                    SendAdminRestaurantNotificationJob::dispatch($payload);
                    $queuedCount++;
                } catch (\Throwable $e) {
                    Log::channel('admin_notifications')->error('Failed to dispatch notification job', [
                        'restaurant_id' => $restaurant->id,
                        'restaurant_name' => $restaurant->name,
                        'email' => $email,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        Log::channel('admin_notifications')->info('Admin notification batch queued', [
            'admin_id' => auth()->id(),
            'subject' => $request->subject,
            'template' => $request->template,
            'queued_count' => $queuedCount,
            'skipped_count' => $skippedCount,
        ]);

        if ($queuedCount > 0) {
            $this->triggerBackgroundQueueWorker();
        }

        if ($queuedCount === 0) {
            return redirect()->route('admin.notifications.index')
                ->with('warning', 'No valid restaurant email addresses were found among the selected restaurants.');
        }

        $msg = "{$queuedCount} notification email(s) have been queued for background delivery.";
        if ($skippedCount > 0) {
            $msg .= " ({$skippedCount} skipped due to missing/invalid email; logged in admin_notifications.log.)";
        }

        return redirect()->route('admin.notifications.index')->with('success', $msg);
    }

    /**
     * Spawn a non-blocking background queue worker so queued emails send automatically
     * even when a persistent Supervisor/queue:work daemon is not running.
     */
    private function triggerBackgroundQueueWorker(): void
    {
        try {
            $phpBinary = defined('PHP_BINARY') && PHP_BINARY ? PHP_BINARY : 'php';
            // When running under Apache/FPM, PHP_BINARY may point to httpd/php-cgi; prefer CLI php if available
            if (stripos($phpBinary, 'httpd') !== false || stripos($phpBinary, 'fpm') !== false || stripos($phpBinary, 'cgi') !== false) {
                $phpBinary = 'php';
            }

            $artisan = base_path('artisan');
            $cmd = escapeshellarg($phpBinary) . ' ' . escapeshellarg($artisan) . ' queue:work --stop-when-empty --tries=3';

            if (DIRECTORY_SEPARATOR === '\\') {
                @pclose(@popen('start /B "" ' . $cmd . ' > NUL 2>&1', 'r'));
            } else {
                @exec($cmd . ' > /dev/null 2>&1 &');
            }
        } catch (\Throwable $e) {
            Log::channel('admin_notifications')->warning('Could not auto-start background queue worker', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
