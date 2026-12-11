<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectPayment extends Model
{
    protected $fillable = [
        'project_id',
        'client_account_id',
        'employee_id',
        'currency_id',
        'amount',
        'payment_date',
        'note',
        'transaction_id',
        'created_by',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function clientAccount()
    {
        return $this->belongsTo(Account::class, 'client_account_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}
