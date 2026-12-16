<?php

namespace Lifo\PhpDateHelper;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Will be renamed to {@link DateHelper} in v3.0.
 */
class ImmutableDateHelper
{
    /**
     * Create an immutable date from the given value, falling back to the current date and time.
     * Date objects retain their timezone and fractional seconds.
     */
    public static function create(DateTimeInterface|int|string|null $when = null, ?DateTimeZone $tz = null): DateTimeImmutable
    {
        if ($when instanceof DateTimeImmutable) {
            return $when;
        }
        if ($when instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($when);
        }

        $when ??= 'now';
        if (is_numeric($when)) {
            $when = '@' . $when;
        }

        $dt = date_create_immutable($when, $tz) ?: new DateTimeImmutable();
        // A Unix timestamp carries its own timezone, so apply the requested timezone afterward.
        if ($tz && str_starts_with($when, '@')) {
            $dt = $dt->setTimezone($tz);
        }

        return $dt;
    }

    /**
     * Return Sunday at midnight for the week containing the given date.
     */
    public static function sunday(DateTimeInterface|int|string|null $when = null, ?DateTimeZone $tz = null): DateTimeImmutable
    {
        $dt = self::create($when, $tz)->setTime(0, 0);
        // if you 'last sunday' when we're already on sunday it'll skip back 1 more week
        if ($dt->format('w') !== '0') {
            $dt = $dt->modify('last sunday');
        }
        return $dt;
    }

    /**
     * Return Saturday at midnight for the week containing the given date.
     */
    public static function saturday(DateTimeInterface|int|string|null $when = null, ?DateTimeZone $tz = null): DateTimeImmutable
    {
        return self::sunday($when, $tz)->modify('6 days');
    }

    /**
     * Return a distinct immutable date with the same value.
     */
    public static function copy(DateTimeInterface|int|string|null $dt): DateTimeImmutable
    {
        return clone self::create($dt);
    }

    /**
     * Return -1, 0, or 1 when the left date is earlier than, equal to, or later than the right date.
     */
    public static function cmp(DateTimeInterface|int|string $left, DateTimeInterface|int|string $right): int
    {
        return self::create($left) <=> self::create($right);
    }

    /**
     * Snap the given date to the next interval boundary.
     *
     * @param int $interval Interval, in seconds
     */
    public static function snap(DateTimeInterface|int|string|null $dt, int $interval = 300): DateTimeImmutable
    {
        $dt = self::create($dt);
        $time = $dt->getTimestamp();
        return self::create($time - $time % $interval + $interval, $dt->getTimezone());
    }

    /**
     * Format the given date, or return null for an empty value.
     */
    public static function toDateString(DateTimeInterface|int|string|null $when = null, ?DateTimeZone $tz = null, string $format = DATE_RFC3339): ?string
    {
        return $when ? self::create($when, $tz)->format($format) : null;
    }

    /**
     * Check whether the value is a date object or starts with a date in YYYY-MM-DD format.
     */
    public static function isDateLike(DateTimeInterface|int|string|null $when): bool
    {
        if (!$when) {
            return false;
        }
        return $when instanceof DateTimeInterface || preg_match('/^\d\d\d\d-\d\d-\d\d(T?\d\d:\d\d:\d\d)?/', $when);
    }

    /**
     * Format a date's distance from the present or a given interval.
     * Include seconds only when the interval has no years, months, or days.
     */
    public static function timeAgo(DateInterval|DateTimeInterface|int|string|null $interval, int $parts = 3): string
    {
        if (!$interval instanceof DateInterval) {
            $interval = self::create($interval)->diff(new DateTimeImmutable());
        }

        $format = [];
        if ($interval->y) $format[] = '%y year' . ($interval->y != 1 ? 's' : '');
        if ($interval->m) $format[] = '%m month' . ($interval->m != 1 ? 's' : '');
        if ($interval->d) {
            if ($interval->d > 6) {
                $weeks = floor($interval->d / 7);
                $days = ceil($interval->d % 7);
                $format[] = $weeks . ' week' . ($weeks != 1 ? 's' : '');
                if ($days) {
                    $format[] = $days . ' day' . ($days != 1 ? 's' : '');
                }
            } else {
                $format[] = '%d day' . ($interval->d != 1 ? 's' : '');
            }
        }
        if ($interval->h) $format[] = '%h hour' . ($interval->h != 1 ? 's' : '');
        if ($interval->i) $format[] = '%i minute' . ($interval->i != 1 ? 's' : '');
        if ($interval->s and !($interval->y or $interval->m or $interval->d)) $format[] = '%s second' . ($interval->s != 1 ? 's' : '');
        $fmt = implode(', ', array_slice($format, 0, $parts));
        return $interval->format($fmt);
    }

    /**
     * Format a date based on whether it falls on the reference date, in the same year, or in another year.
     *
     * @param array|null $format Optional formats keyed by 'today', 'year', and 'other'.
     */
    public static function timeWhen(DateTimeInterface|int|string|null $time, DateTimeInterface|string|null $now = null, ?array $format = null): string
    {
        $time = $time instanceof DateTimeInterface
            ? self::create($time)
            : (date_create_immutable((string)$time) ?: new DateTimeImmutable());
        $now = $now instanceof DateTimeInterface
            ? self::create($now)
            : new DateTimeImmutable($now ?? 'now');

        $format = array_replace([
            'today' => 'g:i a',
            'year'  => 'M j',
            'other' => 'm/d/Y',
        ], $format ?? []);

        $fmt = match (true) {
            $time->format('Y-m-d') == $now->format('Y-m-d') => $format['today'],
            $time->format('Y') == $now->format('Y') => $format['year'],
            default => $format['other'],
        };
        return $time->format($fmt);
    }
}
