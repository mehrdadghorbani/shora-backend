<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class JalaliDate
{
    /** Display as Y/m/d (Gregorian fallback when Jalali lib unavailable). */
    public static function format(DateTimeInterface|string|null $date): ?string
    {
        if ($date === null) {
            return null;
        }

        $carbon = $date instanceof DateTimeInterface
            ? Carbon::instance($date)
            : Carbon::parse($date);

        if (class_exists(\Morilog\Jalali\Jalalian::class)) {
            return \Morilog\Jalali\Jalalian::fromCarbon($carbon)->format('Y/m/d');
        }

        [$jy, $jm, $jd] = JalaliCalendar::toJalali($carbon);

        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    public static function parse(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $normalized = str_replace(['/', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], ['-', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], trim($value));

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $normalized, $m)) {
            $year = (int) $m[1];
            if ($year >= 1300 && $year <= 1500) {
                if (class_exists(\Morilog\Jalali\Jalalian::class)) {
                    return \Morilog\Jalali\Jalalian::fromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[3]))->toCarbon();
                }

                [$gy, $gm, $gd] = JalaliCalendar::jalaliToGregorian($year, (int) $m[2], (int) $m[3]);

                return Carbon::create($gy, $gm, $gd)->startOfDay();
            }
        }

        return Carbon::parse($normalized);
    }

    /** Jalali month key for due periods, e.g. 1404-02. */
    public static function currentMonthKey(): string
    {
        if (class_exists(\Morilog\Jalali\Jalalian::class)) {
            return \Morilog\Jalali\Jalalian::now()->format('Y-m');
        }

        return JalaliCalendar::nowMonthKey();
    }

    /**
     * Normalize period query (1404-02, 1404/02, or year+month params) to YYYY-MM.
     */
    public static function normalizeMonthKey(?string $period, ?string $year = null, ?string $month = null): ?string
    {
        if ($period !== null && trim($period) !== '') {
            $normalized = str_replace('/', '-', trim($period));
            if (preg_match('/^(\d{4})-(\d{1,2})$/', $normalized, $m)) {
                return sprintf('%04d-%02d', (int) $m[1], (int) $m[2]);
            }

            return null;
        }

        if ($year !== null && $month !== null && trim($year) !== '' && trim($month) !== '') {
            return sprintf('%04d-%02d', (int) $year, (int) $month);
        }

        return null;
    }

    public static function monthStartCarbon(string $periodKey): ?Carbon
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $periodKey, $m)) {
            return null;
        }

        $year = (int) $m[1];
        $month = (int) $m[2];

        if (class_exists(\Morilog\Jalali\Jalalian::class)) {
            return \Morilog\Jalali\Jalalian::fromFormat(
                'Y-m-d',
                sprintf('%04d-%02d-01', $year, $month),
            )->toCarbon()->startOfDay();
        }

        return JalaliCalendar::monthStartCarbon($year, $month);
    }

    public static function monthKeyFromGregorian(Carbon $date): string
    {
        if (class_exists(\Morilog\Jalali\Jalalian::class)) {
            return \Morilog\Jalali\Jalalian::fromCarbon($date)->format('Y-m');
        }

        return JalaliCalendar::monthKeyFromGregorian($date);
    }

    /** @return array{0: string, 1: string}|null [period_key, month label] */
    public static function parseMonthKey(?string $key): ?array
    {
        $normalized = self::normalizeMonthKey($key, null, null);
        if (! $normalized || ! preg_match('/^(\d{4})-(\d{2})$/', $normalized, $m)) {
            return null;
        }

        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
            5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
            9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
        ];

        $month = (int) $m[2];
        $label = ($months[$month] ?? $m[2]).' '.$m[1];

        return [$normalized, $label];
    }

    public static function formatMonthPeriodLabel(?string $periodKey): ?string
    {
        $parsed = self::parseMonthKey($periodKey);

        return $parsed[1] ?? null;
    }
}
