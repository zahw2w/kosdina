<?php

namespace Modules\Advertisements\Models;

use Illuminate\Database\Eloquent\Model;

class AdvertisementWorkflowAudit extends Model
{
    protected $table = 'advertisement_workflow_audits';
    protected $guarded = [];
    protected $casts = [
        'extra' => 'array',
    ];
}
