<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Dates are typed in Shamsi; the website works with Gregorian only. */
class ShamsiDatesTest extends TestCase
{
    public function test_shamsi_input_becomes_gregorian(): void
    {
        Route::middleware('web')->post('/_shamsi_test', fn (Request $r) => $r->all());
        Route::middleware('web')->get('/_shamsi_test', fn (Request $r) => $r->all());

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class)
            ->post('/_shamsi_test', [
                'expense_date' => '1405/09/24',
                'persian_digits' => '۱۴۰۵/۰۹/۰۵',
                'date_range' => '1405/09/01 - 1405/09/30',
                'items' => [['date' => '1403/12/30']],
                'already' => '2026-12-15',
                'impossible' => '1405/12/30',
                'note' => 'paid 1405/09/24 cash',
                'amount' => '1405',
            ])
            ->assertExactJson([
                'expense_date' => '2026-12-15',
                'persian_digits' => '2026-11-26',
                'date_range' => '2026-11-22 - 2026-12-21',
                'items' => [['date' => '2025-03-20']],
                'already' => '2026-12-15',
                'impossible' => '1405/12/30',
                'note' => 'paid 1405/09/24 cash',
                'amount' => '1405',
            ]);

        $this->get('/_shamsi_test?date_from=1405/09/01&date_to=1405/09/30')
            ->assertExactJson(['date_from' => '2026-11-22', 'date_to' => '2026-12-21']);
    }

    public function test_dates_are_shown_in_shamsi(): void
    {
        $this->assertSame('1405/09/24', shamsi('2026-12-15'));
        $this->assertSame('1405/09/24', input_date(now()->setDate(2026, 12, 15)));
        $this->assertSame('', shamsi(null));
    }
}
