<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Contracts\Auditable;
use App\Contracts\AuditLogger;
use App\Enums\EventToAudit;
use App\Jobs\LogAuditEventJob;
use App\Support\Config;
use Illuminate\Support\Facades\Auth;
use LogicException;
use MinVWS\AuditLogger\Contracts\LoggableUser;

use function array_intersect_key;
use function implode;
use function in_array;
use function sprintf;

class ModelAuditLogger implements AuditLogger
{
    /**
     * @throws LogicException If the model or action is not configured
     */
    public function logModelEvent(Auditable $model, EventToAudit $eventToAudit): void
    {
        $class = $model::class;
        $segment = $model->getSegment();
        $prefix = $model->getPrefix();
        $eventCode = $segment * 100 + $eventToAudit->eventActionInt();
        $routingKey = $prefix . '_' . $eventToAudit->value;
        $attributes = $this->extractAuditedAttributes($model, $eventToAudit);
        $source = Config::string('app.name');
        $event = new AuditEvent($eventCode, $routingKey, $class, $eventToAudit->value);
        $event->withSource($source);
        $user = Auth::user();

        if ($user instanceof LoggableUser) {
            $event->withActor($user);
        }

        LogAuditEventJob::dispatch(
            $event
                ->withData($attributes->plain())
                ->withPiiData($attributes->encrypted()),
        );
    }

    /**
     * Helps determine which attributes to log for the given event.
     *
     * @throws LogicException If there is overlap between $audited and $auditedEncrypted
     */
    private function extractAuditedAttributes(Auditable $auditable, EventToAudit $eventToAudit): AuditEventData
    {
        $this->throwOnOverlap($auditable);

        if (in_array($eventToAudit, [EventToAudit::CREATED, EventToAudit::UPDATED], true)) {
            return new AuditEventData(
                $auditable->getDirtyAudited(),
                $auditable->getDirtyAuditedEncrypted(),
            );
        }

        return new AuditEventData(
            $auditable->getAuditedAttributes(),
            $auditable->getAuditedEncryptedAttributes(),
        );
    }

    /**
     * @throws LogicException
     */
    private function throwOnOverlap(Auditable $auditable): void
    {
        $audited = $auditable->getAuditedAttributes();
        $auditedEncrypted = $auditable->getAuditedEncryptedAttributes();
        $intersection = array_intersect_key($audited, $auditedEncrypted);

        if (!empty($intersection)) {
            throw new LogicException(
                sprintf(
                    'Configuration error in %s: fields cannot be in both $audited and $auditedEncrypted: %s',
                    $auditable::class,
                    implode(', ', $intersection),
                ),
            );
        }
    }
}
