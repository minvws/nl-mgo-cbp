<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit;

use App\Enums\EventToAudit;
use App\Jobs\LogAuditEventJob;
use App\Models\User;
use App\Support\Audit\ModelAuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use LogicException;
use Tests\TestCase;
use Tests\Unit\Support\Audit\Stubs\AuditableStub;
use Tests\Unit\Support\Audit\Stubs\OverlapAuditableStub;

use function config;

class ModelAuditLoggerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();
    }

    public function testLogModelEventDispatchesLogAuditEventJob(): void
    {
        config(['app.name' => 'app']);
        Auth::shouldReceive('user')->andReturn(null);

        $model = new AuditableStub();
        $logger = new ModelAuditLogger();

        $logger->logModelEvent($model, EventToAudit::CREATED);

        Bus::assertDispatched(LogAuditEventJob::class, function (LogAuditEventJob $job) {
            $event = $job->event;
            return $event->eventKey === 'client_C'
                && $event->eventCode === '10101'
                && $event->data === ['plain' => true]
                && $event->piiData === ['encrypted' => true];
        });
    }

    public function testLogModelEventAddsActorWhenAuthenticated(): void
    {
        config(['app.name' => 'app']);
        $user = User::factory()->create();
        Auth::login($user);

        $model = new AuditableStub();
        $logger = new ModelAuditLogger();

        $logger->logModelEvent($model, EventToAudit::DELETED);

        Bus::assertDispatched(LogAuditEventJob::class, function (LogAuditEventJob $job) use ($user) {
            return $job->event->actor === $user;
        });
    }

    public function testOverlapThrows(): void
    {
        $model = new OverlapAuditableStub();
        $logger = new ModelAuditLogger();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Configuration error in Tests\Unit\Support\Audit\Stubs\OverlapAuditableStub: fields cannot be in both $audited and $auditedEncrypted: 1',
        );
        $logger->logModelEvent($model, EventToAudit::EXECUTED);
    }
}
