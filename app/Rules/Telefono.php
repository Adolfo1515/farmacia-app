<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida un telefono chileno: 9 digitos, con o sin el 56 adelante. Se guarda segun el primer digito:
 * 9 celular (+56 9 1234 5678), 2 fijo de Santiago (+56 2 2765 4321)
 * y 3 a 8 fijo de regiones con codigo de area de 2 digitos (+56 41 223 4455).
 */
class Telefono implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valor = (string) $value;

        if (!preg_match('/^\+56 [29] \d{4} \d{4}$/', $valor) && !preg_match('/^\+56 [3-8]\d \d{3} \d{4}$/', $valor)) {
            $fail('El :attribute debe tener 9 dígitos y empezar con 2 a 9. Ej: +56 9 1234 5678, +56 2 2765 4321 o +56 41 223 4455.');
        }
    }

    // Deja el telefono como se guarda. Si no tiene el largo correcto se devuelve tal cual para que falle la validacion
    public static function normalizar($telefono)
    {
        $telefono = trim((string) $telefono);

        if ($telefono == '') {
            return null;
        }

        $digitos = preg_replace('/[^0-9]/', '', $telefono);

        if (strlen($digitos) == 11 && substr($digitos, 0, 2) == '56') {
            $digitos = substr($digitos, 2);
        }

        if (strlen($digitos) != 9 || $digitos[0] == '0' || $digitos[0] == '1') {
            return $telefono;
        }

        // Celular y Santiago: un digito de codigo. Regiones: dos digitos de codigo de area
        if ($digitos[0] == '9' || $digitos[0] == '2') {
            return '+56 ' . $digitos[0] . ' ' . substr($digitos, 1, 4) . ' ' . substr($digitos, 5, 4);
        }

        return '+56 ' . substr($digitos, 0, 2) . ' ' . substr($digitos, 2, 3) . ' ' . substr($digitos, 5, 4);
    }
}
