<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class user extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public $incrementing = false;

    protected $casts = ['allow_mobile' => 'boolean', 'status' => 'boolean'];

    protected static function booted(): void
    {
        static::updated(function (self $user) {
            if ($user->wasChanged('password')) {
                $user->tokens()->delete();
            }
        });
    }

    protected $connection = 'mysql';

    protected $table = 'users';

    // public $incrementing = true;
    protected $primaryKey = 'id';

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'username',
        'full_name',
        'phone',
        'email',
        'password',
        'role_id',
        'status',
        'image',
        'allow_mobile',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];
}
