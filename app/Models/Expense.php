<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'expense_type',
        'expense_category_id',
        'project_id',
        'employee_id',
        'paid_from_account_id',
        'vendor_account_id',
        'currency_id',
        'amount',
        'expense_date',
        'description',
        'attachment_path',
        'transaction_id',
        'status',
        'created_by'
    ];


    public function expenseCategory() {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }
    public function paidFromAccount() {
        return $this->belongsTo(Account::class, 'paid_from_account_id');
    }

    public function vendorAccount() {
        return $this->belongsTo(Account::class, 'vendor_account_id');
    }

    public function currency() {
        return $this->belongsTo(Currency::class);
    }

    public function project() {
        return $this->belongsTo(Project::class);
    }

    public function employee() {
        return $this->belongsTo(Employee::class);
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
