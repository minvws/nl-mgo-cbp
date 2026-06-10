<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\EventToAudit;

interface Auditable
{
    /**
     * @return array<string, mixed>
     */
    public function getAuditedAttributes(): array;

    /**
     * @return array<string, mixed>
     */
    public function getAuditedEncryptedAttributes(): array;

    /**
     * @return array<string, mixed>
     */
    public function getDirtyAudited(): array;

    /**
     * @return array<string, mixed>
     */
    public function getDirtyAuditedEncrypted(): array;

    /**
     * @return array<int, EventToAudit>
     */
    public function getEventsToAudit(): array;

    public function getSegment(): int;

    public function getPrefix(): string;

    /**
     * Get all of the current attributes on the model.
     *
     * @return array<string, mixed>
     */
    public function getAttributes(); //phpcs:ignore

    /**
     * Get the attributes that have been changed since the last sync.
     *
     * @return array<string, mixed>
     */
    public function getDirty(); //phpcs:ignore
}
