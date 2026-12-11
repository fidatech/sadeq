<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialPurchase extends Model
{
    protected $fillable = [
        'material_id',
        'quantity',
        'purchase_price',
        'sale_price',
        'total_cost',
        'currency_id',
        'vendor_account_id',
        'paid_from_account_id',
        'project_id',
        'purchase_date',
        'notes',
        'payment_status',
        'expense_id',
        'created_by',
    ];

    protected $casts = [
        'quantity'       => 'float',
        'purchase_price' => 'float',
        'sale_price'     => 'float',
        'total_cost'     => 'float',
        'purchase_date'  => 'date',
    ];

    public function material()   { return $this->belongsTo(Material::class); }
    public function currency()   { return $this->belongsTo(Currency::class); }
    public function vendor()     { return $this->belongsTo(Account::class, 'vendor_account_id'); }
    public function paidFrom()   { return $this->belongsTo(Account::class, 'paid_from_account_id'); }
    public function project()    { return $this->belongsTo(Project::class); }
}
