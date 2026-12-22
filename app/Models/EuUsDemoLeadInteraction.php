<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EuUsDemoLeadInteraction extends Model
{
    use HasFactory;

    protected $table = 'eu_us_demo_lead_interactions';

    protected $fillable = [
        'eu_us_demo_lead_id',
        'user_id',
        'notes',
    ];

    public function lead()
    {
        return $this->belongsTo(EuUsDemoLead::class, 'eu_us_demo_lead_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
