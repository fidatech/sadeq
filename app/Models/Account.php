<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Account extends Model
{
    /** The main cash account (1) and the Purchases account (2): used by the system, never deleted. */
    public const PROTECTED_IDS = [1, 2];

    public function isProtected(): bool
    {
        return in_array((int) $this->id, self::PROTECTED_IDS, true);
    }

    use LogsActivity;

    protected static $logName = 'account';
    protected static $logOnlyDirty = true;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['*'])
            ->useLogName('account')
            ->setDescriptionForEvent(fn(string $eventName) => "Account {$eventName}");
    }

    protected $fillable = [
        'name',
        'code',
        'contact',
        'address',
        'company',
        'account_sub_category_id',
        'is_active',
        'bi_icon',
        'bi_icon_color',
        'profile_bg',
        'is_safe',
        'created_by',
        'user_id',
    ];

    // Common account types used for business logic
    const TYPES = [
        'customer',
        'saraf',
        'bank',
        'office',
        'expense',
        'employee',
    ];

    /** Relationships */

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }
    /** Scopes */

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeType($query, $type)
    {
        return $query->whereHas('subCategory', function ($q) use ($type) {
            $q->where('name', $type);
        });
    }

    protected static function booted()
    {
        // main cash and Purchases are never deleted, whatever deletes them
        static::deleting(function (Account $account) {
            if ($account->isProtected()) {
                throw new \RuntimeException(__('ui.account_protected'));
            }
        });

        static::creating(function ($account) {
            // Generate consistent profile background color based on account code
            $colors = ['#FF6B6B', '#6BCB77', '#4D96FF', '#988890', '#9D4EDD', '#00C2D1', '#FF9F1C'];
            $index = crc32($account->code) % count($colors);
            $account->profile_bg = $colors[$index];
        });
    }

    // Accessor for initials (e.g., 'AR', 'EX')
    public function getInitialsAttribute()
    {
        return strtoupper(substr($this->code, 0, 2));
    }

    // Relationship: Belongs to a sub-category
    public function subCategory()
    {
        return $this->belongsTo(AccountSubCategory::class, 'account_sub_category_id');
    }


    // Shortcut relationship: Category through SubCategory
    public function category()
    {
        return $this->subCategory?->category;
    }

    // Dynamically get icon from related category
    // Change to avoid conflict with actual column
    public function getCategoryIconAttribute()
    {
        return $this->category()?->bi_icon ?? 'bi-question-circle';
    }

    public function getCategoryIconColorAttribute()
    {
        return $this->category()?->bi_icon_color ?? '#6c757d';
    }



    // Relationship: Belongs to a user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The next free '#00012' code, from a starting number; codes already in use are skipped. */
    public static function nextCode(?int $from = null): string
    {
        $n = $from ?? ((int) static::max('id') + 1);
        while (static::where('code', '#'.str_pad($n, 5, '0', STR_PAD_LEFT))->exists()) {
            $n++;
        }

        return '#'.str_pad($n, 5, '0', STR_PAD_LEFT);
    }

}
