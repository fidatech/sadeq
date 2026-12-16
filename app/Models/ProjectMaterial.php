<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectMaterial extends Model
{
    protected $fillable = [
        'project_id',
        'material_id',
        'material_purchase_id',
        'quantity',
        'unit_price',
        'currency_id',
        'total_cost',
        'created_by',
    ];

    // RELATIONSHIPS
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class , 'material_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function materialPurchase()
    {
        return $this->belongsTo(MaterialPurchase::class, 'material_purchase_id');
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
