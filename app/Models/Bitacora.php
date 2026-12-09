<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Bitacora extends Model
{
    protected $table = 'bitacora';

    // La bitacora no se edita: solo tiene fecha de creacion
    const UPDATED_AT = null;

    // Acciones y su nombre en pantalla
    const ACCIONES = [
        'login' => 'Inicio de sesión',
        'login_fallido' => 'Intento fallido',
        'logout' => 'Cierre de sesión',
        'usuario_creado' => 'Usuario creado',
        'usuario_editado' => 'Usuario editado',
        'cambio_rol' => 'Cambio de rol',
        'usuario_estado' => 'Cambio de estado',
        'lote_cuarentena' => 'Cuarentena de lote',
        'venta_anulada' => 'Venta anulada',
        'ajuste_inventario' => 'Ajuste de inventario',
        'cierre_caja' => 'Cierre de caja',
        'respaldo_creado' => 'Respaldo creado',
        'respaldo_descargado' => 'Respaldo descargado',
    ];

    protected $fillable = [
        'user_id',
        'accion',
        'descripcion',
        'ip',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // Registra un evento con el usuario conectado y la IP de la peticion
    public static function registrar($accion, $descripcion = null, $userId = null)
    {
        return self::create([
            'user_id' => $userId ?? Auth::id(),
            'accion' => $accion,
            'descripcion' => $descripcion,
            'ip' => request()->ip(),
        ]);
    }

    public function getNombreAccionAttribute()
    {
        return self::ACCIONES[$this->accion] ?? $this->accion;
    }

    //Relacion uno a muchos inversa
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
