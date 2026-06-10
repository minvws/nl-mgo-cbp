<?php

declare(strict_types=1);

namespace App\Enums;

use InvalidArgumentException;

use function array_key_exists;
use function sprintf;

enum EventToAudit: string
{
    case CREATED = 'C';
        // Note that retrieved is also triggered on relational loads, which causes this event to be triggered a lot.
    case RETRIEVED = 'R';
    case UPDATED = 'U';
    case DELETED = 'D';
    case EXECUTED = 'E';

    /**
     * @return array<string, self>
     */
    public static function getLabelsMap(): array
    {
        return [
            'created' => self::CREATED,
            'retrieved' => self::RETRIEVED,
            'updated' => self::UPDATED,
            'deleted' => self::DELETED,
            'executed' => self::EXECUTED,
        ];
    }

    public function eventActionInt(): int
    {
        return match ($this) {
            self::CREATED => 1,
            self::RETRIEVED => 2,
            self::UPDATED => 3,
            self::DELETED => 4,
            self::EXECUTED => 5,
        };
    }

    /**
     * @Throws InvalidArgumentException
     */
    public static function fromString(string $event): ?self
    {
        $map = self::getLabelsMap();

        if (!array_key_exists($event, $map)) {
            throw new InvalidArgumentException(sprintf("Unknown event type: %s", $event));
        }

        return $map[$event];
    }
}
