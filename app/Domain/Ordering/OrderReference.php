<?php

declare(strict_types=1);

namespace App\Domain\Ordering;

use DateTimeImmutable;
use DateTimeZone;

/** Domain invariant 19: `SL-YYYYMMDD-NNNNNN`, the date in Gaza and a number that starts at 1 each day. */
final class OrderReference
{
    public const int MAX_PER_DAY = 999_999;

    public static function of(DateTimeImmutable $at, int $number): string
    {
        return sprintf('SL-%s-%06d', self::inGaza($at)->format('Ymd'), $number);
    }

    /** The day whose sequence the number comes from. */
    public static function day(DateTimeImmutable $at): string
    {
        return self::inGaza($at)->format('Y-m-d');
    }

    private static function inGaza(DateTimeImmutable $at): DateTimeImmutable
    {
        return $at->setTimezone(new DateTimeZone('Asia/Gaza'));
    }
}
