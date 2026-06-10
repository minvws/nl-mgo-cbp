<?php

declare(strict_types=1);

namespace Tests\Unit\Events\Logging;

use App\Enums\EventToAudit;
use App\Events\Logging\ExtendedGeneralLogEvent;
use PHPUnit\Framework\TestCase;

class ExtendedGeneralLogEventTest extends TestCase
{
    public function testAsEventCodeSetsEventCode(): void
    {
        $event = new class extends ExtendedGeneralLogEvent {
        };
        $event->asEventCode(EventToAudit::UPDATED);
        $this->assertSame(EventToAudit::UPDATED->value, $event->getEventCode());
    }
}
