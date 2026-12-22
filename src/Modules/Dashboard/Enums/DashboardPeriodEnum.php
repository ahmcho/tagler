<?php

namespace Tagler\Modules\Dashboard\Enums;

use Carbon\CarbonImmutable;

/**
 * The time range of the dashboard graphs. Days are counted per day, a year is counted per month.
 */
enum DashboardPeriodEnum: string
{
    case SevenDays = '7d';
    case ThirtyDays = '30d';
    case TwelveMonths = '12m';

    public function isMonthly(): bool
    {
        return $this === self::TwelveMonths;
    }

    /**
     * The first moment of the range. The range includes the current day or month.
     */
    public function start(CarbonImmutable $now): CarbonImmutable
    {
        return match ($this) {
            self::SevenDays => $now->startOfDay()->subDays(6),
            self::ThirtyDays => $now->startOfDay()->subDays(29),
            self::TwelveMonths => $now->startOfMonth()->subMonths(11),
        };
    }

    /**
     * Every day (`2026-12-22`) or month (`2026-12`) of the range, oldest first.
     *
     * @return list<string>
     */
    public function buckets(CarbonImmutable $now): array
    {
        $start = $this->start($now);

        return match ($this) {
            self::SevenDays => array_map(fn (int $day): string => $start->addDays($day)->format('Y-m-d'), range(0, 6)),
            self::ThirtyDays => array_map(fn (int $day): string => $start->addDays($day)->format('Y-m-d'), range(0, 29)),
            self::TwelveMonths => array_map(fn (int $month): string => $start->addMonths($month)->format('Y-m'), range(0, 11)),
        };
    }
}
