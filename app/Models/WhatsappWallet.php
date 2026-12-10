<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappWallet extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_wallets';

    protected $fillable = [
        'restaurant_id',
        'balance',
        'total_credited',
        'total_debited',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'total_credited' => 'decimal:2',
        'total_debited' => 'decimal:2',
    ];

    public function restaurant()
    {
        return $this->belongsTo(RestaurantMaster::class, 'restaurant_id');
    }

    public function transactions()
    {
        return $this->hasMany(WhatsappWalletTransaction::class, 'wallet_id')->orderByDesc('id');
    }
}
