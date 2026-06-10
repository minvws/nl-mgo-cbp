<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

class OverlapAuditableStub extends AuditableStub
{
    public function getAuditedEncryptedAttributes(): array
    {
        return ['plain' => true];
    }
}
