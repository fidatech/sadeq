<?php

if (! function_exists('asset_v')) {
    /**
     * URL of a file in public/ with its modification time appended, so browsers can
     * cache it for a year and still pick up a new version the moment it changes.
     */
    function asset_v(string $path): string
    {
        static $urls = [];

        return $urls[$path] ??= asset($path).'?v='.(is_file(public_path($path)) ? filemtime(public_path($path)) : '0');
    }
}

if (! function_exists('shamsi')) {
    /**
     * A date shown in Shamsi (solar Hijri), as in Afghanistan: 1405/09/22, or 1405/09/22 14:30 with $time.
     * Accepts a Carbon/DateTime or a string; empty gives ''. Used where the page is not a browser page
     * (PDF and Excel exports); browser pages are converted by public/fida/js/shamsi.js.
     */
    function shamsi($value, bool $time = false): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        try {
            $date = $value instanceof \DateTimeInterface ? \Illuminate\Support\Carbon::instance($value) : \Illuminate\Support\Carbon::parse($value);
        } catch (\Throwable) {
            return (string) $value;
        }

        return \Morilog\Jalali\Jalalian::fromCarbon($date)->format($time ? 'Y/m/d H:i' : 'Y/m/d');
    }
}

if (! function_exists('shamsi_day')) {
    /** Day and Shamsi month name, for chart labels: "22 قوس" (Afghan month names, in the page's language). */
    function shamsi_day($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $j = \Morilog\Jalali\Jalalian::fromCarbon(\Illuminate\Support\Carbon::parse($value));
        $months = [
            'ps' => ['وری', 'غویی', 'غبرګولی', 'چنګاښ', 'زمری', 'وږی', 'تله', 'لړم', 'لیندۍ', 'مرغومی', 'سلواغه', 'کب'],
            'en' => ['Hamal', 'Sawr', 'Jawza', 'Saratan', 'Asad', 'Sunbula', 'Mizan', 'Aqrab', 'Qaws', 'Jadi', 'Dalw', 'Hut'],
        ][app()->getLocale()] ?? ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'];

        return $j->getDay().' '.$months[$j->getMonth() - 1];
    }
}

if (! function_exists('input_date')) {
    /** The value of a date box: Shamsi (1405/09/24), empty when there is no date. */
    function input_date($value): string
    {
        return shamsi($value);
    }
}

if (! function_exists('default_currency_id')) {
    /** The currency forms start with: AFN (App\Support\Money::defaultCurrencyId). */
    function default_currency_id(): ?int
    {
        static $id = false;

        return $id === false ? ($id = \App\Support\Money::defaultCurrencyId()) : $id;
    }
}
