<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Material extends Model
{
    use LogsActivity;

    protected static $logName = 'material';
    protected static $logOnlyDirty = true;

    protected $fillable = [
        'name',
        'unit',
        'purchase_price',
        'sale_price',
        'currency_id',
        'available_items',
        'description',
        'is_active',
    ];

    protected $casts = [
        'purchase_price'  => 'float',
        'sale_price'      => 'float',
        'available_items' => 'float',
        'is_active'       => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('material')
            ->setDescriptionForEvent(fn(string $eventName) => "Material {$eventName}");
    }

    // A material can be used in many projects
    public function projectMaterials()
    {
        return $this->hasMany(ProjectMaterial::class);
    }

    // A material is associated with one currency
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
    
    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_materials')
            ->withPivot([
                'quantity',
                'unit_price',
                'currency_id',
                'total_cost',
                'vendor_account_id',
                'purchased_at',
                'expense_id',
            ])
            ->withTimestamps();
    }

    // Helper: total quantity used across all projects (if you still need it)
    public function getTotalUsedAttribute()
    {
        return (float) $this->projectMaterials()->sum('quantity');
    }
}
