<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida un RUT chileno con su digito verificador (modulo 11).
 * Acepta 12.345.678-9, 12345678-9 o 123456789.
 */
class Rut implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!self::esValido($value)) {
            $fail('El :attribute no es válido.');
        }
    }

    // Deja el RUT como se guarda en la base de datos: sin puntos, con guion y K mayuscula
    public static function normalizar($rut)
    {
        $rut = strtoupper(preg_replace('/[^0-9kK]/', '', (string) $rut));

        if (strlen($rut) < 2) {
            return $rut;
        }

        $numero = ltrim(substr($rut, 0, -1), '0');
        $dv = substr($rut, -1);

        return $numero . '-' . $dv;
    }

    // RUT con puntos para mostrar en pantalla: 12.345.678-9
    public static function formatear($rut)
    {
        $rut = self::normalizar($rut);

        if (strpos($rut, '-') === false) {
            return $rut;
        }

        list($numero, $dv) = explode('-', $rut);

        return number_format((int) $numero, 0, ',', '.') . '-' . $dv;
    }

    public static function esValido($rut)
    {
        $rut = self::normalizar($rut);

        if (!preg_match('/^(\d{7,8})-([0-9K])$/', $rut, $partes)) {
            return false;
        }

        return self::digitoVerificador($partes[1]) === $partes[2];
    }

    // Calcula el digito verificador multiplicando por 2, 3, 4, 5, 6, 7 de derecha a izquierda
    public static function digitoVerificador($numero)
    {
        $suma = 0;
        $factor = 2;

        for ($i = strlen($numero) - 1; $i >= 0; $i--) {
            $suma += $numero[$i] * $factor;
            $factor = $factor == 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);

        if ($resto == 11) {
            return '0';
        }

        if ($resto == 10) {
            return 'K';
        }

        return (string) $resto;
    }
}
