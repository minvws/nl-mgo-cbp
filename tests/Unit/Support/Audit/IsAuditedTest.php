<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Audit;

use App\Contracts\AuditLogger;
use App\Enums\EventToAudit;
use LogicException;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Tests\Unit\Support\Audit\Stubs\DefaultEventsAuditableModel;
use Tests\Unit\Support\Audit\Stubs\NotAModel;
use Tests\Unit\Support\Audit\Stubs\NotAuditableModel;
use Tests\Unit\Support\Audit\Stubs\SampleAuditableModel;

use function app;
use function class_basename;
use function strtolower;

class IsAuditedTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->instance(AuditLogger::class, $this->createMock(AuditLogger::class));
    }

    public function testBootIsAuditedThrowsWhenNotModel(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Tests\Unit\Support\Audit\Stubs\NotAModel: IsAudited trait should only be used on Eloquent models.');
        NotAModel::bootIsAudited();
    }

    public function testBootIsAuditedThrowsWhenNotAuditable(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Tests\Unit\Support\Audit\Stubs\NotAuditableModel: Model must implement Auditable interface to use IsAudited trait.',
        );
        NotAuditableModel::bootIsAudited();
    }

    public function testAuditHandlerSkipsWhenEventNotEnabled(): void
    {
        $logger = $this->createMock(AuditLogger::class);
        $handler = $this->getAuditHandler(EventToAudit::DELETED, $logger);
        $logger->expects($this->never())->method('logModelEvent');
        $handler(new SampleAuditableModel());
    }

    public function testAuditHandlerLogsWhenEventEnabled(): void
    {
        $logger = $this->createMock(AuditLogger::class);
        $logger->expects($this->once())->method('logModelEvent');
        $handler = $this->getAuditHandler(EventToAudit::CREATED, $logger);
        $handler(new SampleAuditableModel());
    }

    public function testGetPrefixDefaultsToLowerBasename(): void
    {
        $model = new SampleAuditableModel();
        $this->assertSame(strtolower(class_basename($model)), $model->getPrefix());
    }

    public function testEnsureFieldExistsThrowsWhenMissing(): void
    {
        $model = new SampleAuditableModel();
        $model->segment = null;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'Tests\Unit\Support\Audit\Stubs\SampleAuditableModel: Model must define a $segment property for auditing.',
        );
        $model->getSegment();
    }

    public function testAuditedAttributeHelpers(): void
    {
        $model = new SampleAuditableModel();
        $model->attributesData = ['name' => 'John', 'email' => 'john@example.test'];
        $model->dirtyData = ['name' => 'John'];
        $model->audited = ['name'];
        $model->auditedEncrypted = ['email'];

        $this->assertSame(['name' => 'John'], $model->getAuditedAttributes());
        $this->assertSame(['email' => 'john@example.test'], $model->getAuditedEncryptedAttributes());
        $this->assertSame(['name' => 'John'], $model->getDirtyAudited());
        $this->assertSame([], $model->getDirtyAuditedEncrypted());
    }

    public function testAuditedAttributesThrowsWhenFieldListContainsNonStrings(): void
    {
        $model = new SampleAuditableModel();
        $model->audited = ['name', 123];

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Tests\Unit\Support\Audit\Stubs\SampleAuditableModel: $audited must be a list of attribute names.');
        $model->getAuditedAttributes();
    }

    public function testDefaultEventsToAuditIsReturned(): void
    {
        $model = new DefaultEventsAuditableModel();

        $this->assertSame(
            [EventToAudit::CREATED, EventToAudit::UPDATED, EventToAudit::DELETED],
            $model->getEventsToAudit(),
        );
    }

    public function testGetPrefixReturnsCustomPrefix(): void
    {
        $model = new DefaultEventsAuditableModel();

        $this->assertSame('custom', $model->getPrefix());
    }

    private function getAuditHandler(EventToAudit $event, AuditLogger $logger): callable
    {
        $method = new ReflectionMethod(SampleAuditableModel::class, 'auditHandler');
        return $method->invoke(null, $logger, $event);
    }
}
