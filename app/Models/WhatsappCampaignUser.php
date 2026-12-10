<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappCampaignUser extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_campaign_users';

    protected $fillable = [
        'campaign_id',
        'restaurant_id',
        'name',
        'phone',
        'source',
        'created_by',
    ];

    public function campaign()
    {
        return $this->belongsTo(WhatsappCampaign::class, 'campaign_id');
    }

    public function restaurant()
    {
        return $this->belongsTo(RestaurantMaster::class, 'restaurant_id');
    }
}
