<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ExpenseCategory extends Model
{
    use LogsActivity;

    protected static $logName = 'expense_category';
    protected static $logOnlyDirty = true;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('expense_category')
            ->setDescriptionForEvent(fn(string $eventName) => "Expense Category {$eventName}");
    }

    protected $fillable = [
        'name',
        'description',
    ];
}
