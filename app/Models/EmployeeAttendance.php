<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'project_id',
        'date',
        'status',
        'check_in',
        'check_out',
        'hours',
    ];

    protected $casts = [
        'date'       => 'date',
        'check_in'   => 'datetime:H:i',
        'check_out'  => 'datetime:H:i',
        'hours'      => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
