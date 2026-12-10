<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_settings';

    protected $fillable = [
        'per_sms_rate',
        'updated_by',
    ];

    protected $casts = [
        'per_sms_rate' => 'decimal:4',
    ];

    /**
     * Get the current global per-SMS / per-WhatsApp message rate.
     */
    public static function getGlobalRate(): float
    {
        $setting = static::query()->orderBy('id')->first();
        if (!$setting) {
            return 0.50;
        }

        return max(0, (float) $setting->per_sms_rate);
    }

    /**
     * Update (or create) the global per-SMS rate.
     */
    public static function updateGlobalRate(float $rate, ?int $userId = null): self
    {
        $setting = static::query()->orderBy('id')->first();
        if (!$setting) {
            return static::create([
                'per_sms_rate' => max(0, round($rate, 4)),
                'updated_by' => $userId,
            ]);
        }

        $setting->per_sms_rate = max(0, round($rate, 4));
        $setting->updated_by = $userId;
        $setting->save();

        return $setting;
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
