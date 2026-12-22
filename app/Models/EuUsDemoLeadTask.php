<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EuUsDemoLeadTask extends Model
{
    use HasFactory;

    protected $table = 'eu_us_demo_lead_tasks';

    protected $fillable = [
        'eu_us_demo_lead_id',
        'task_title',
        'due_date',
        'description',
        'is_completed',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_completed' => 'boolean',
    ];

    public function lead()
    {
        return $this->belongsTo(EuUsDemoLead::class, 'eu_us_demo_lead_id');
    }
}
