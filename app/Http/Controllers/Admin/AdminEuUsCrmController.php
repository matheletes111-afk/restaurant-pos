<?php

namespace App\Http\Controllers\Admin;

use App\Models\EuUsDemoLead;
use App\Models\EuUsDemoLeadInteraction;
use App\Models\EuUsDemoLeadTask;

class AdminEuUsCrmController extends AdminCrmController
{
    protected string $leadModel = EuUsDemoLead::class;
    protected string $interactionModel = EuUsDemoLeadInteraction::class;
    protected string $taskModel = EuUsDemoLeadTask::class;
    protected string $leadForeignKey = 'eu_us_demo_lead_id';
    protected string $crmRoutePrefix = 'admin.eu-us-leads';
    protected string $crmTitle = 'US / EU CRM';
    protected bool $isEuUsCrm = true;
}
