<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit\Stubs;

use App\Contracts\Auditable;
use App\Support\Audit\IsAudited;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModelAuditableStub extends Model implements Auditable
{
    use IsAudited;

    public ?int $segment = null;
    public ?string $prefix = null;
    public array $audited = [];
    public array $auditedEncrypted = [];

    /** @var array<string,mixed> */
    public array $attributesData = [];

    /** @var array<string,mixed> */
    public array $dirtyData = [];

    public function getAttributes(): array
    {
        return $this->attributesData;
    }

    public function getDirty(): array
    {
        return $this->dirtyData;
    }
}
