<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Jobs\LogAuditEventJob;
use Illuminate\Support\Facades\Log;
use MinVWS\AuditLogger\Loggers\LogEventInterface;
use MinVWS\Logging\Laravel\LogService;
use RuntimeException;
use Tests\TestCase;

class LogAuditEventJobTest extends TestCase
{
    public function testHandleLogsEvent(): void
    {
        $logService = $this->createMock(LogService::class);
        $event = $this->createMock(LogEventInterface::class);
        $logService->expects($this->once())->method('log')->with($event);

        $job = new LogAuditEventJob($event);
        $job->handle($logService);
    }

    public function testFailedLogsError(): void
    {
        $event = $this->createMock(LogEventInterface::class);
        $event->method('getEventKey')->willReturn('rk');

        Log::spy();

        $job = new LogAuditEventJob($event);
        $job->failed(new RuntimeException());

        Log::shouldHaveReceived('error')->once();
    }
}
