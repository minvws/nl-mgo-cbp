<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Stubs\App\Models;

use RuntimeException;

class BrokenAuditableModel extends BaseAuditableStub
{
    public function getEventsToAudit(): array
    {
        throw new RuntimeException();
    }

    public function getSegment(): int
    {
        return 999;
    }

    public function getPrefix(): string
    {
        return 'broken';
    }
}
