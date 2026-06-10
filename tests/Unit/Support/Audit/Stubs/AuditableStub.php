<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

use App\Contracts\Auditable;
use App\Enums\EventToAudit;

class AuditableStub implements Auditable
{
    public function getAuditedAttributes(): array
    {
        return ['plain' => true];
    }

    public function getAuditedEncryptedAttributes(): array
    {
        return ['encrypted' => true];
    }

    public function getDirtyAudited(): array
    {
        return ['plain' => true];
    }

    public function getDirtyAuditedEncrypted(): array
    {
        return ['encrypted' => true];
    }

    public function getEventsToAudit(): array
    {
        return [EventToAudit::CREATED, EventToAudit::DELETED];
    }

    public function getSegment(): int
    {
        return 101;
    }

    public function getPrefix(): string
    {
        return 'client';
    }

    public function getAttributes(): array
    {
        return [];
    }

    public function getDirty(): array
    {
        return [];
    }
}
