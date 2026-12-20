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

        // each employee's earnings from this project: salary (wages for the days worked) and profit share.
        // Once completed they are what was booked; before, what completion would book now.
        $completed = $this->status === 'completed';
        $team = $this->employees()->orderBy('employees.id')->get();
        $days = \App\Models\EmployeeAttendance::where('project_id', $this->id)
            ->whereIn('status', ['present', 'half_day', 'on_site'])
            ->selectRaw('employee_id, COUNT(*) as n')->groupBy('employee_id')->pluck('n', 'employee_id');
        $booked = $completed ? $this->expenses()->whereNotNull('employee_id')->get(['employee_id', 'amount', 'currency_id'])
            ->groupBy('employee_id')->map(fn ($rows) => $sum($rows, 'amount')) : collect();
        $bookedShares = $completed ? $this->profitShares()->get()->groupBy('employee_id')
            ->map(fn ($rows) => round((float) $rows->sum('amount'), 2)) : collect();

        $wages = $team->mapWithKeys(fn ($e) => [$e->id => $completed
            ? (float) ($booked[$e->id] ?? 0)
            : self::wageFor($e, (int) ($days[$e->id] ?? 0))]);
        // wages not booked yet come off the profit before the employees' part is worked out (as on completion)
        $pending = $completed ? 0 : round($wages->sum(), 2);
        $pool = round(max($contract - $expenses - $pending, 0) * self::PROFIT_SHARE_RATE, 2);
        $weights = (float) $team->sum(fn ($e) => (float) $e->pivot->share_weight);

        $shares = $team->map(function ($e) use ($completed, $bookedShares, $pool, $weights, $wages, $days) {
            $weight = (float) $e->pivot->share_weight;
            $share = $completed ? (float) ($bookedShares[$e->id] ?? 0)
                : ($weights > 0 ? round($pool * $weight / $weights, 2) : 0);
            $salary = round((float) $wages[$e->id], 2);

            return [
                'employee_id' => $e->id,
                'name'        => $e->name,
                'days'        => (int) ($days[$e->id] ?? 0),
                'weight'      => $weight,
                'percent'     => $weights > 0 ? round($weight / $weights * 100, 2) : 0,
                'salary'      => $salary,
                'amount'      => $share,
                'total'       => round($salary + $share, 2),
            ];
        })->values()->all();
        if ($completed) {
            $pool = round(collect($shares)->sum('amount'), 2);
        }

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
            'wages_pending' => $pending,
            'team_salary' => round(collect($shares)->sum('salary'), 2),
            'team_total'  => round(collect($shares)->sum('total'), 2),
        ];
    }

    /** An employee's wage for [days] worked: daily wage × days, or monthly salary / 30 × days (as on completion). */
    public static function wageFor(Employee $e, int $days): float
    {
        if ($days <= 0) {
            return 0;
        }

        return match ($e->salary_type) {
            'daily'   => round($days * (float) ($e->daily_wage ?? 0), 2),
            'monthly' => round($days * (float) ($e->monthly_salary ?? 0) / 30, 2),
            default   => 0,
        };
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
