<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappCampaign extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_campaigns';

    protected $fillable = [
        'restaurant_id',
        'campaign_name',
        'message_content',
        'message_count',
        'rate_applied',
        'total_cost',
        'status',
        'wallet_transaction_id',
        'created_by',
    ];

    protected $casts = [
        'message_count' => 'integer',
        'rate_applied' => 'decimal:4',
        'total_cost' => 'decimal:2',
    ];

    public function restaurant()
    {
        return $this->belongsTo(RestaurantMaster::class, 'restaurant_id');
    }

    public function transaction()
    {
        return $this->belongsTo(WhatsappWalletTransaction::class, 'wallet_transaction_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users()
    {
        return $this->hasMany(WhatsappCampaignUser::class, 'campaign_id')->orderByDesc('id');
    }
}
