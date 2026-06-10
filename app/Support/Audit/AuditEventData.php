<?php

declare(strict_types=1);

namespace App\Support\Audit;

final class AuditEventData
{
    /**
     * @param array<string,mixed> $plain
     * @param array<string,mixed> $encrypted
     */
    public function __construct(
        private array $plain = [],
        private array $encrypted = [],
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function plain(): array
    {
        return $this->plain;
    }

    /**
     * @return array<string,mixed>
     */
    public function encrypted(): array
    {
        return $this->encrypted;
    }
}
