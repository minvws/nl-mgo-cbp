<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Contracts\Auditable;
use App\Contracts\AuditLogger;
use App\Enums\EventToAudit;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

use function app;
use function array_fill_keys;
use function array_filter;
use function array_flip;
use function array_intersect_key;
use function array_keys;
use function class_basename;
use function count;
use function in_array;
use function is_array;
use function is_string;
use function is_subclass_of;
use function sprintf;

trait IsAudited
{
    /**
     * Registers hooks for all Eloquent events mapped in EventToAudit when the model boots.
     *
     * @throws LogicException when used on classes that are not Eloquent models or do not implement Auditable
     */
    public static function bootIsAudited(): void
    {
        /** @var AuditLogger $auditLogger */
        $auditLogger = app(AuditLogger::class);

        if (!is_subclass_of(static::class, Model::class)) {
            throw new LogicException(
                sprintf(
                    '%s: IsAudited trait should only be used on Eloquent models.',
                    static::class,
                ),
            );
        }

        if (!is_subclass_of(static::class, Auditable::class)) {
            throw new LogicException(
                sprintf(
                    '%s: Model must implement Auditable interface to use IsAudited trait.',
                    static::class,
                ),
            );
        }

        foreach (EventToAudit::getLabelsMap() as $eloquentEvent => $auditEvent) {
            static::$eloquentEvent(
                self::auditHandler($auditLogger, $auditEvent),
            );
        }
    }

    /**
     * Builds a model event handler that logs the audit event if the model opted in via getEventsToAudit().
     */
    private static function auditHandler(
        AuditLogger $auditLogger,
        EventToAudit $event,
    ): callable {
        return static function (Auditable $model) use ($auditLogger, $event): void {
            if (!in_array($event, $model->getEventsToAudit(), true)) {
                return;
            }

            $auditLogger->logModelEvent($model, $event);
        };
    }

    /**
     * Registers a custom "executed" model event as this is not provided by Eloquent out of the box.
     */
    public static function executed(Closure $callback): void
    {
        static::registerModelEvent('executed', $callback);
    }

    /**
     * Returns the current values of attributes explicitly listed in $audited on the model.
     *
     * @return array<string, mixed>
     */
    public function getAuditedAttributes(): array
    {
        return $this->getAuditedAttributesFor('audited');
    }

    /**
     * Returns the current values of attributes explicitly listed in $auditedEncrypted on the model.
     *
     * @return array<string, mixed>
     */
    public function getAuditedEncryptedAttributes(): array
    {
        return $this->getAuditedAttributesFor('auditedEncrypted');
    }

    /**
     * Returns dirty attributes limited to the non-encrypted audit whitelist, so only opted-in changes are returned.
     *
     * @return array<string, mixed>
     */
    public function getDirtyAudited(): array
    {
        return $this->filterDirtyAttributes(
            $this->getAuditedAttributesFor('audited'),
        );
    }

    /**
     * Returns dirty attributes limited to the encrypted audit whitelist, so only opted-in sensitive changes are returned.
     *
     * @return array<string, mixed>
     */
    public function getDirtyAuditedEncrypted(): array
    {
        return $this->filterDirtyAttributes(
            $this->getAuditedAttributesFor('auditedEncrypted'),
        );
    }

    /**
     * Returns the list of audit events this model wants to record.
     *
     * @return array<int, EventToAudit>
     */
    public function getEventsToAudit(): array
    {
        return $this->eventsToAudit ?? [
            EventToAudit::CREATED,
            EventToAudit::UPDATED,
            EventToAudit::DELETED,
        ];
    }

    /**
     * Retrieves the model's audit segment identifier, asserting it is defined.
     */
    public function getSegment(): int
    {
        $this->ensureFieldExists('segment');

        return $this->segment;
    }

    /**
     * Returns the routing prefix for audit events (e.g. for redis channels), defaulting to the lowercase model basename.
     * This prefix is used for routing audit events.
     * For example when using redis.
     */
    public function getPrefix(): string
    {
        $prefix = $this->prefix ?? null;

        return is_string($prefix) ? $prefix : Str::lower(class_basename($this));
    }

    /**
     * Ensures a required field exists.
     *
     * @throws LogicException when the field is missing or null
     */
    protected function ensureFieldExists(string $fieldName): void
    {
        if ($this->$fieldName === null) {
            throw new LogicException(
                sprintf(
                    '%s: Model must define a $%s property for auditing.',
                    static::class,
                    $fieldName,
                ),
            );
        }
    }

    /**
     * Filters dirty attributes down to a provided whitelist of auditable fields.
     *
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function filterDirtyAttributes(array $fields): array
    {
        $dirty = $this->getDirty();
        $allowed = array_flip(array_keys($fields));

        return array_intersect_key($dirty, $allowed);
    }

    /**
     * Returns the model attributes filtered to the list defined on the given audit field (e.g. $audited or $auditedEncrypted).
     *
     * @return array<string, mixed>
     */
    private function getAuditedAttributesFor(string $field): array
    {
        $this->ensureFieldExists($field);

        $fields = $this->$field;
        $attributeNames = is_array($fields) ? array_filter($fields, is_string(...)) : [];

        if (!is_array($fields) || count($attributeNames) !== count($fields)) {
            throw new LogicException(sprintf('%s: $%s must be a list of attribute names.', static::class, $field));
        }

        return array_intersect_key(
            $this->getAttributes(),
            array_fill_keys($attributeNames, true),
        );
    }
}
