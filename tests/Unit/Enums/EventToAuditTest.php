<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\EventToAudit;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EventToAuditTest extends TestCase
{
    public function testFromStringReturnsEnum(): void
    {
        $this->assertSame(EventToAudit::CREATED, EventToAudit::fromString('created'));
        $this->assertSame(EventToAudit::EXECUTED, EventToAudit::fromString('executed'));
    }

    public function testFromStringThrowsOnUnknown(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EventToAudit::fromString('unknown');
    }

    public function testEventActionIntMapping(): void
    {
        $this->assertSame(1, EventToAudit::CREATED->eventActionInt());
        $this->assertSame(5, EventToAudit::EXECUTED->eventActionInt());
    }
}
