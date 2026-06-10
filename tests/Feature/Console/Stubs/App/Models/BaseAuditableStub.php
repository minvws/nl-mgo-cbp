<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Stubs\App\Models;

use App\Contracts\Auditable;
use App\Enums\EventToAudit;

abstract class BaseAuditableStub implements Auditable
{
    public function getAuditedAttributes(): array
    {
        return [];
    }

    public function getAuditedEncryptedAttributes(): array
    {
        return [];
    }

    public function getDirtyAudited(): array
    {
        return [];
    }

    public function getDirtyAuditedEncrypted(): array
    {
        return [];
    }

    public function getAttributes(): array
    {
        return [];
    }

    public function getDirty(): array
    {
        return [];
    }

    /**
     * @return array<int, EventToAudit>
     */
    abstract public function getEventsToAudit(): array;

    abstract public function getSegment(): int;

    abstract public function getPrefix(): string;
}
