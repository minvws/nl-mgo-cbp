<?php

declare(strict_types=1);

namespace App\Events\Logging;

use App\Enums\EventToAudit;
use MinVWS\AuditLogger\Events\Logging\GeneralLogEvent;

abstract class ExtendedGeneralLogEvent extends GeneralLogEvent
{
    public function asEventCode(EventToAudit $eventToAudit): static
    {
        $this->eventCode = $eventToAudit->value;
        return $this;
    }
}
