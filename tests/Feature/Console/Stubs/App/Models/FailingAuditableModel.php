<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Stubs\App\Models;

use RuntimeException;

class FailingAuditableModel extends BaseAuditableStub
{
    public function getEventsToAudit(): array
    {
        return [];
    }

    public function getSegment(): int
    {
        throw new RuntimeException('Failed to resolve segment');
    }

    public function getPrefix(): string
    {
        return 'failing';
    }
}
