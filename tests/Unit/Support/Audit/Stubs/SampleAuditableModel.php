<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

use App\Enums\EventToAudit;

class SampleAuditableModel extends BaseModelAuditableStub
{
    public ?int $segment = 999;
    public array $audited = ['name'];
    public array $auditedEncrypted = ['email'];
    public array $eventsToAudit = [EventToAudit::CREATED];
}
