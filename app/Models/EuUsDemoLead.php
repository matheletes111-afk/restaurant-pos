<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EuUsDemoLead extends Model
{
    use HasFactory;

    protected $table = 'eu_us_demo_leads';

    protected $fillable = [
        'region',
        'full_name',
        'restaurant_name',
        'phone_number',
        'email_address',
        'city',
        'outlet_format',
        'interested_plan',
        'notes',
        'source',
        'status',
        'followup_date',
        'followup_notes',
        'register_done',
    ];

    protected $casts = [
        'followup_date' => 'datetime',
    ];

    public function interactions()
    {
        return $this->hasMany(EuUsDemoLeadInteraction::class, 'eu_us_demo_lead_id');
    }

    public function tasks()
    {
        return $this->hasMany(EuUsDemoLeadTask::class, 'eu_us_demo_lead_id');
    }
}
