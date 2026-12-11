<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Transaction extends Model
{
    use LogsActivity;

    protected static $logName = 'transaction';
    protected static $logOnlyDirty = true;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('transaction')
            ->setDescriptionForEvent(fn(string $eventName) => "Transaction {$eventName}");
    }

    protected $fillable = [
        'table_name',
        'table_row_id',
        'account_id',
        'currency_id',
        'amount',
        'transaction_type',
        'is_cash',
        'note',
        'status',
        'is_visible',
        'created_by',
    ];

    public function accountable()
    {
        return $this->morphTo(null, 'table_name', 'table_row_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    // Accessors for blades / json
    public function getCurrencyCodeAttribute()
    {
        return $this->currency->code ?? '';
    }

    public function getAccountCodeAttribute()
    {
        return $this->account->code ?? '';
    }

    public function getAccountBgAttribute()
    {
        return $this->account->profile_bg ?? '#0d6efd';
    }
}
