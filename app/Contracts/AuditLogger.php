<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\EventToAudit;

interface AuditLogger
{
    public function logModelEvent(Auditable $model, EventToAudit $eventToAudit): void;
}
