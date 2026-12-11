<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryPayment extends Model
{
    protected $fillable = [
        'employee_id',
        'cash_account_id',
        'employee_account_id',
        'payment_date',
        'present_days',
        'half_days',
        'absent_days',
        'salary_amount',
        'month',
        'year',
        'notes',
        'created_by',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function cashAccount()
    {
        return $this->belongsTo(Account::class, 'cash_account_id');
    }

    public function employeeAccount()
    {
        return $this->belongsTo(Account::class, 'employee_account_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
