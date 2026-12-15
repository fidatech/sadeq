<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Project extends Model
{
    use LogsActivity;

    protected static $logName = 'project';
    protected static $logOnlyDirty = true;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('project')
            ->setDescriptionForEvent(fn(string $eventName) => "Project {$eventName}");
    }

    protected $fillable = [
        'name',
        'code',
        'client_account_id',
        'location',
        'start_date',
        'end_date',
        'status',
        'currency_id',
        'contract_amount',
        'total_expenses',
        'total_profit',
        'description',
        'created_by',
    ];

    protected $casts = [
        'start_date'     => 'date',
        'end_date'       => 'date',
        'contract_amount' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'total_profit'   => 'decimal:2',
    ];

    public function clientAccount()
    {
        return $this->belongsTo(Account::class, 'client_account_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'project_employee')
            ->withPivot(['role', 'share_weight', 'is_lead'])
            ->withTimestamps()
            ->orderBy('employees.id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class)
            ->where('expense_type', 'project');
    }

    public function dailyReports()
    {
        return $this->hasMany(ProjectDailyReport::class, 'project_id');
    }

    public function profitShares()
    {
        return $this->hasMany(ProjectProfitShareDetail::class, 'project_id');
    }

    public function getTotalMaterialCostAttribute()
    {
        return (float) $this->projectMaterials()->sum('total_cost');
    }

    public function getTotalOtherExpensesAttribute()
    {
        return (float) $this->expenses()->sum('amount');
    }

    public function getTotalExpensesComputedAttribute()
    {
        return $this->total_material_cost + $this->total_other_expenses;
    }

    public function projectMaterials()
    {
        return $this->hasMany(ProjectMaterial::class);
    }

    public function payments()
    {
        return $this->hasMany(ProjectPayment::class);
    }

    public function materials()
    {
        // If you still want a direct materials list
        return $this->belongsToMany(Material::class, 'project_materials')
            ->withPivot([
                'material_purchase_id',
                'quantity',
                'unit_price',
                'currency_id',
                'total_cost'
            ])
            ->withTimestamps();
    }
}
