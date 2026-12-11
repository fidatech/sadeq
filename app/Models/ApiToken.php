<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A sign-in token of the mobile app (only its SHA-256 is stored). */
class ApiToken extends Model
{
    protected $fillable = ['user_id', 'name', 'token_hash', 'last_used_at'];

    protected $casts = ['last_used_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Make a token for the user and return its plain text, which is shown once. */
    public static function issue(User $user, ?string $name): string
    {
        $plain = Str::random(64);
        static::create(['user_id' => $user->id, 'name' => $name, 'token_hash' => hash('sha256', $plain)]);

        return $plain;
    }

    public static function findByPlain(?string $plain): ?self
    {
        return $plain ? static::where('token_hash', hash('sha256', $plain))->first() : null;
    }
}
