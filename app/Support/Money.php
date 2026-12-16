<?php

namespace App\Support;

use App\Models\Currency;

/**
 * Amounts in different currencies, brought to one currency with the rates of the currencies page
 * (each rate is the number of units for 1 of the base currency, e.g. USD 1, AFN 66.41).
 */
class Money
{
    private static ?array $rates = null;

    public static function rates(): array
    {
        return self::$rates ??= Currency::pluck('exchange_rate', 'id')->map(fn ($r) => (float) $r ?: 1.0)->all();
    }

    public static function forget(): void
    {
        self::$rates = null;
    }

    public static function convert(float $amount, ?int $from, ?int $to): float
    {
        if (! $from || ! $to || $from === $to) {
            return $amount;
        }
        $rates = self::rates();

        return $amount / ($rates[$from] ?? 1.0) * ($rates[$to] ?? 1.0);
    }

    /** The currency forms start with: AFN, else the default currency, else the first. */
    public static function defaultCurrencyId(): ?int
    {
        return Currency::where('code', 'AFN')->value('id')
            ?? Currency::where('is_default', true)->value('id')
            ?? Currency::orderBy('id')->value('id');
    }
}
