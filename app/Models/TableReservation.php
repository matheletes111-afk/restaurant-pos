<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TableReservation extends Model
{
    use HasFactory;

    protected $table = 'table_reservations';

    protected $fillable = [
        'restaurant_id',
        'reservation_code',
        'customer_name',
        'customer_phone',
        'reservation_date',
        'preferred_time',
        'guest_count',
        'special_message',
        'status',
        'table_id',
        'restaurant_remarks',
        'order_id',
        'allotted_at',
        'updated_by',
    ];

    protected $casts = [
        'reservation_date' => 'date',
        'guest_count' => 'integer',
        'allotted_at' => 'datetime',
    ];

    public function restaurant()
    {
        return $this->belongsTo(RestaurantMaster::class, 'restaurant_id');
    }

    public function table()
    {
        return $this->belongsTo(TableManage::class, 'table_id');
    }

    public function order()
    {
        return $this->belongsTo(OrderManage::class, 'order_id');
    }

    public function getReservationDateTime(): Carbon
    {
        $dateStr = $this->reservation_date instanceof Carbon
            ? $this->reservation_date->format('Y-m-d')
            : Carbon::parse($this->reservation_date)->format('Y-m-d');

        return Carbon::parse($dateStr . ' ' . $this->preferred_time);
    }

    public function getFormattedTimeAttribute(): string
    {
        try {
            return Carbon::parse($this->preferred_time)->format('h:i A');
        } catch (\Throwable $e) {
            return (string) $this->preferred_time;
        }
    }

    /**
     * True only when reservation is Accepted, has a table, and current time is
     * strictly within 2 hours BEFORE the reserved date/time (not after it has passed).
     */
    public function isWithinTwoHoursBefore(?Carbon $now = null): bool
    {
        if ($this->status !== 'Accepted' || empty($this->table_id)) {
            return false;
        }

        $now = $now ?: Carbon::now();
        $resDt = $this->getReservationDateTime();

        if ($resDt->lessThanOrEqualTo($now)) {
            return false;
        }

        $minutesUntil = $now->diffInMinutes($resDt, false);

        return $minutesUntil > 0 && $minutesUntil <= 120;
    }

    /**
     * Find an Accepted reservation for today on the given table within 2 hours before its time.
     */
    public static function getUpcomingWarningForTable(int $tableId, int $restaurantId, ?Carbon $now = null): ?self
    {
        $now = $now ?: Carbon::now();
        $today = $now->format('Y-m-d');

        $candidates = static::where('restaurant_id', $restaurantId)
            ->where('table_id', $tableId)
            ->where('status', 'Accepted')
            ->whereDate('reservation_date', $today)
            ->orderBy('preferred_time')
            ->get();

        foreach ($candidates as $candidate) {
            if ($candidate->isWithinTwoHoursBefore($now)) {
                return $candidate;
            }
        }

        return null;
    }
}
