<?php

use Morilog\Jalali\Jalalian;
use Carbon\Carbon;

if (!function_exists('to_shamsi')) {
    function to_shamsi($date, $format = 'Y/m/d')
    {
        if (!$date) return null;
        return Jalalian::fromDateTime($date)->format($format);
    }
}

if (!function_exists('shamsi_to_gregorian')) {
    function shamsi_to_gregorian($year, $month, $day)
    {
        return Jalalian::fromFormat('Y-m-d', "$year-$month-$day")
            ->toCarbon()
            ->toDateString();
    }
}
