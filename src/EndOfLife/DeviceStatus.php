<?php

namespace App\EndOfLife;

use App\Entity\OsVersionSupport;

class DeviceStatus
{
    const int UPDATE_LEAD_DAYS = 300;

    public function __construct(public ?OsVersionSupport $latest, public ?OsVersionSupport $current, public ?OsVersionSupport $lts)
    {
    }

    public function isEndOfLifeExpired(): bool
    {
        return $this->current !== null && $this->current->getEolFrom() < new \DateTimeImmutable();
    }

    public function willExpiredSoon(): bool
    {
        return $this->current !== null && $this->current->getEolFrom() < new \DateTimeImmutable()->modify("+" . self::UPDATE_LEAD_DAYS . "days");
    }

    public function getRemainingDays(): int|null
    {
        return $this->current?->getEolFrom() ? new \DateTimeImmutable()->diff($this->current->getEolFrom())->days : null;
    }
}
