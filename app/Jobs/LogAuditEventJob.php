<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use MinVWS\AuditLogger\Loggers\LogEventInterface;
use MinVWS\Logging\Laravel\LogService;
use Throwable;

class LogAuditEventJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        public LogEventInterface $event,
    ) {
        $this->onQueue('audit');
    }

    public function handle(LogService $logService): void
    {
        $logService->log($this->event);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Audit job failed after all retry attempts', [
            'event_key' => $this->event->getEventKey(),
            'exception' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'attempts' => $this->attempts(),
            'job_id' => $this->job?->getJobId(),
        ]);
    }
}
