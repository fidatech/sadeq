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
        'received_in_account_id',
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

    /** The project's totals follow every change of its records. */
    protected static function booted(): void
    {
        $sync = function ($row) {
            Project::syncTotalsOf($row->project_id);
            if ($row->wasChanged('project_id')) {
                Project::syncTotalsOf($row->getOriginal('project_id'));
            }
        };
        static::saved($sync);
        static::deleted($sync);
    }
}
