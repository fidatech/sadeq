<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'position',
        'salary_type',
        'daily_wage',
        'monthly_salary',
        'joining_date',
        'account_id',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'is_active' => 'boolean',
        'daily_wage' => 'decimal:2',
        'monthly_salary' => 'decimal:2',
    ];

    // Relationship with Account
    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_employee')
            ->withPivot(['role', 'share_weight', 'is_lead'])
            ->withTimestamps();
    }
}
