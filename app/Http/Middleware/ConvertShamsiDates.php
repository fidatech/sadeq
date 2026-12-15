<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Morilog\Jalali\CalendarUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dates are shown and typed in Shamsi (1405/09/24); the database and every calculation use
 * Gregorian only. Any value sent to the website that is a Shamsi date (or a range
 * "1405/09/01 - 1405/09/30") becomes Gregorian here, before validation and controllers see it.
 * Gregorian values pass unchanged, so older pages and the mobile app keep working.
 */
class ConvertShamsiDates
{
    private const DATE = '(1[34]\d\d)[\/\-.](\d{1,2})[\/\-.](\d{1,2})';

    public function handle(Request $request, Closure $next): Response
    {
        $request->query->replace($this->convert($request->query->all()));
        if ($request->isJson()) {
            $request->json()->replace($this->convert($request->json()->all()));
        } else {
            $request->request->replace($this->convert($request->request->all()));
        }

        return $next($request);
    }

    private function convert(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->convert($value);
            } elseif (is_string($value) && $value !== '' && strlen($value) <= 40) {
                $data[$key] = self::toGregorian($value);
            }
        }

        return $data;
    }

    /** "1405/09/24" → "2026-12-15"; "1405/09/01 - 1405/09/30" → "2026-11-22 - 2026-12-21"; anything else unchanged. */
    public static function toGregorian(string $value): string
    {
        $v = strtr(trim($value), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        if (preg_match('#^'.self::DATE.'$#', $v, $m)) {
            return self::one((int) $m[1], (int) $m[2], (int) $m[3]) ?? $value;
        }
        if (preg_match('#^'.self::DATE.'\s+(?:-|–|to|تا|تر)\s+'.self::DATE.'$#u', $v, $m)) {
            $a = self::one((int) $m[1], (int) $m[2], (int) $m[3]);
            $b = self::one((int) $m[4], (int) $m[5], (int) $m[6]);

            return $a && $b ? "$a - $b" : $value;
        }

        return $value;
    }

    private static function one(int $y, int $m, int $d): ?string
    {
        if (! CalendarUtils::checkDate($y, $m, $d)) {
            return null;
        }
        [$gy, $gm, $gd] = CalendarUtils::toGregorian($y, $m, $d);

        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }
}
