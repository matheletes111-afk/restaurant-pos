<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappWalletTransaction extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_wallet_transactions';

    protected $fillable = [
        'restaurant_id',
        'wallet_id',
        'type',
        'amount',
        'rate_applied',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'description',
        'meta',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'rate_applied' => 'decimal:4',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'meta' => 'array',
    ];

    public function wallet()
    {
        return $this->belongsTo(WhatsappWallet::class, 'wallet_id');
    }

    public function restaurant()
    {
        return $this->belongsTo(RestaurantMaster::class, 'restaurant_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
