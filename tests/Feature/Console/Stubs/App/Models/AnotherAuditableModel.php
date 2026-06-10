<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Stubs\App\Models;

use App\Enums\EventToAudit;

class AnotherAuditableModel extends BaseAuditableStub
{
    public function getEventsToAudit(): array
    {
        return [EventToAudit::CREATED, EventToAudit::UPDATED];
    }

    public function getSegment(): int
    {
        return 202;
    }

    public function getPrefix(): string
    {
        return 'another';
    }
}
