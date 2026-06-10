<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Events\Logging\ExtendedGeneralLogEvent;

use function class_basename;
use function sprintf;

class AuditEvent extends ExtendedGeneralLogEvent
{
    public function __construct(
        public readonly int $code,
        public readonly string $key,
        public readonly string $modelClass,
        public string $actionCode,
    ) {
        parent::__construct();

        $this->eventCode = (string) $this->code;
        $this->eventKey = $this->key;
        $this->actionCode = $actionCode;
    }

    public function getEventCode(): string
    {
        return (string) $this->code;
    }

    public function getEventKey(): string
    {
        return $this->key;
    }

    public function getMessage(): string
    {
        return sprintf(
            'Audit %s for %s',
            $this->key,
            class_basename($this->modelClass),
        );
    }
}
