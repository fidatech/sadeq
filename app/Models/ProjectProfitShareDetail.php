<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectProfitShareDetail extends Model
{
    protected $table = 'project_profit_share_details';

    protected $fillable = [
        'project_id',
        'employee_id',
        'share_weight',
        'share_percent',
        'amount',
        'transaction_id',
        'created_by',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
