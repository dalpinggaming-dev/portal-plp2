<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'sandi_awal', 'role', 'must_change_password', 'last_login_at'];

    protected $hidden = ['password', 'sandi_awal', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'sandi_awal' => 'encrypted',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function peserta(): HasOne
    {
        return $this->hasOne(Peserta::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
