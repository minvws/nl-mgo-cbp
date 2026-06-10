<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit;

use App\Support\Audit\AuditEvent;
use PHPUnit\Framework\TestCase;

class AuditEventTest extends TestCase
{
    public function testAccessorsReturnConfiguredValues(): void
    {
        $event = new AuditEvent(10_101, 'client_C', 'App\\Models\\Client', 'C');

        $this->assertSame('10101', $event->getEventCode());
        $this->assertSame('client_C', $event->getEventKey());
        $this->assertSame('Audit client_C for Client', $event->getMessage());
        $this->assertSame('C', $event->actionCode);
    }
}
