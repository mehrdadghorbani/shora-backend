<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Jalali (Persian) calendar conversion without external dependencies.
 */
class JalaliCalendar
{
    /** @return array{0: int, 1: int, 2: int} [year, month, day] */
    public static function toJalali(Carbon $date): array
    {
        return self::gregorianToJalali(
            (int) $date->year,
            (int) $date->month,
            (int) $date->day,
        );
    }

    public static function monthKeyFromGregorian(Carbon $date): string
    {
        [$jy, $jm] = self::toJalali($date);

        return sprintf('%04d-%02d', $jy, $jm);
    }

    public static function monthStartCarbon(int $jalaliYear, int $jalaliMonth): Carbon
    {
        [$gy, $gm, $gd] = self::jalaliToGregorian($jalaliYear, $jalaliMonth, 1);

        return Carbon::create($gy, $gm, $gd)->startOfDay();
    }

    public static function nowMonthKey(): string
    {
        return self::monthKeyFromGregorian(Carbon::now());
    }

    /** @return array{0: int, 1: int, 2: int} */
    public static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $gDaysInMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }

        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) - 80 + $gd + $gDaysInMonth[$gm - 1];

        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /** @return array{0: int, 1: int, 2: int} */
    public static function jalaliToGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + intdiv($jy, 33) * 8 + intdiv($jy % 33 + 3, 4) + $jd;

        if ($jm < 7) {
            $days += ($jm - 1) * 31;
        } else {
            $days += (($jm - 7) * 30) + 186;
        }

        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $days--;
            $gy += 100 * intdiv($days, 36524);
            $days %= 36524;

            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;
        $leap = ($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0);
        $gDaysInMonth = [0, 31, $leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

        for ($gm = 1; $gm <= 12; $gm++) {
            if ($gd <= $gDaysInMonth[$gm]) {
                break;
            }
            $gd -= $gDaysInMonth[$gm];
        }

        return [$gy, $gm, $gd];
    }
}
