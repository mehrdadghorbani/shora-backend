<?php

namespace App\Support;

class Mobile
{
    public static function normalize(string $mobile): string
    {
        $digits = preg_replace('/\D+/', '', $mobile) ?? '';

        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        if (str_starts_with($digits, '9') && strlen($digits) === 10) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public static function isValid(string $mobile): bool
    {
        return (bool) preg_match('/^09\d{9}$/', $mobile);
    }
}
