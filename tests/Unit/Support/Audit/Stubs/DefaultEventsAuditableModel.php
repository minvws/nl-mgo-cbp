<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

class DefaultEventsAuditableModel extends BaseModelAuditableStub
{
    public ?int $segment = 101;
    public ?string $prefix = 'custom';
}
