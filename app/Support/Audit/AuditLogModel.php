<?php

declare(strict_types=1);

namespace App\Support\Audit;

use MinVWS\Logging\Laravel\Models\AuditLog;

class AuditLogModel extends AuditLog
{
    protected $fillable = [
        'user_id',
        'request',
        'pii_request',
        'created_at',
        'event_code',
        'action_code',
        'source',
        'allowed_admin_view',
        'failed',
        'failed_reason',
    ];
}
