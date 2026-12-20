<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Project extends Model
{
    /** The part of a project's profit shared among its employees, by their share weights. */
    public const PROFIT_SHARE_RATE = 0.10;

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

    /**
     * The project's money, all in the project's currency, worked out from its records each time
     * (so it is always right after an add, edit or delete, and amounts in other currencies count
     * at their rate):
     *  contract  – the agreed amount
     *  received  – payments from the client (وصولي)
     *  remaining – still to receive
     *  materials – materials used, other – the other expenses (wages too), expenses – both
     *  profit    – contract − expenses
     *  cash      – received − expenses (money in hand from this project now)
     */
    public function financials(): array
    {
        $to = (int) $this->currency_id;
        $sum = fn ($rows, string $field) => round($rows->sum(fn ($r) => \App\Support\Money::convert((float) $r->{$field}, (int) $r->currency_id, $to)), 2);

        $received  = $sum($this->payments()->get(['amount', 'currency_id']), 'amount');
        $materials = $sum($this->projectMaterials()->get(['total_cost', 'currency_id']), 'total_cost');
        $other     = $sum($this->expenses()->get(['amount', 'currency_id']), 'amount');
        $contract  = (float) $this->contract_amount;
        $expenses  = round($materials + $other, 2);

        // the employees' part of the profit, split by their share weights (as on completion)
        $pool = round(max($contract - $expenses, 0) * self::PROFIT_SHARE_RATE, 2);
        $team = $this->employees()->get();
        $weights = (float) $team->sum(fn ($e) => (float) $e->pivot->share_weight);
        $shares = $team->map(fn ($e) => [
            'employee_id' => $e->id,
            'name'        => $e->name,
            'weight'      => (float) $e->pivot->share_weight,
            'percent'     => $weights > 0 ? round((float) $e->pivot->share_weight / $weights * 100, 2) : 0,
            'amount'      => $weights > 0 ? round($pool * (float) $e->pivot->share_weight / $weights, 2) : 0,
        ])->values()->all();

        return [
            'currency'  => $this->currency?->code,
            'contract'  => $contract,
            'received'  => $received,
            'remaining' => round($contract - $received, 2),
            'materials' => $materials,
            'other'     => $other,
            'expenses'  => $expenses,
            'profit'    => round($contract - $expenses, 2),
            'cash'      => round($received - $expenses, 2),
            'share_rate' => self::PROFIT_SHARE_RATE,
            'share_pool' => $pool,
            'shares'     => $shares,
        ];
    }

    /** Keeps the stored total_expenses / total_profit equal to the records. */
    public function syncTotals(): array
    {
        $f = $this->financials();
        $this->forceFill(['total_expenses' => $f['expenses'], 'total_profit' => $f['profit']])->saveQuietly();

        return $f;
    }

    public static function syncTotalsOf($projectId): void
    {
        if ($projectId && ($project = static::find($projectId))) {
            $project->syncTotals();
        }
    }
}
