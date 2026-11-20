<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    const ROL_ADMIN = 'admin';
    const ROL_VENDEDOR = 'vendedor';
    const ROL_BODEGA = 'bodega';

    // Nombres que se muestran en pantalla
    const ROLES = [
        'admin' => 'Administrador',
        'vendedor' => 'Vendedor',
        'bodega' => 'Bodeguero',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'estado',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'estado' => 'boolean',
    ];

    public function esAdmin()
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public function tieneRol(array $roles)
    {
        return in_array($this->rol, $roles);
    }

    public function getNombreRolAttribute()
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    //Relacion uno a muchos
    public function bitacora()
    {
        return $this->hasMany(Bitacora::class);
    }
}
