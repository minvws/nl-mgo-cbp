<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Stubs\App\Models;

use App\Enums\EventToAudit;

class DuplicateSegmentAuditableModel extends BaseAuditableStub
{
    public function getEventsToAudit(): array
    {
        return [EventToAudit::UPDATED];
    }

    public function getSegment(): int
    {
        return 101;
    }

    public function getPrefix(): string
    {
        return 'duplicate';
    }
}
