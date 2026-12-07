// Formato de RUT y telefono en los campos marcados con data-formato="rut" o data-formato="telefono" (RF-008)

// Calcula el digito verificador (modulo 11)
function calcularDv(numero) {
    let suma = 0;
    let factor = 2;

    for (let i = numero.length - 1; i >= 0; i--) {
        suma += parseInt(numero[i]) * factor;
        factor = factor == 7 ? 2 : factor + 1;
    }

    const resto = 11 - (suma % 11);

    if (resto == 11) {
        return '0';
    }

    if (resto == 10) {
        return 'K';
    }

    return String(resto);
}

// 123456789 -> 12.345.678-9
function formatearRut(valor) {
    const limpio = valor.replace(/[^0-9kK]/g, '').toUpperCase().substring(0, 9);

    if (limpio.length < 2) {
        return limpio;
    }

    const numero = limpio.slice(0, -1).replace(/\D/g, '');
    const dv = limpio.slice(-1);

    return numero.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + '-' + dv;
}

function rutValido(valor) {
    const limpio = valor.replace(/[^0-9kK]/g, '').toUpperCase();

    if (!/^\d{7,8}[0-9K]$/.test(limpio)) {
        return false;
    }

    return calcularDv(limpio.slice(0, -1)) == limpio.slice(-1);
}

// 912345678 -> +56 9 1234 5678 (celular), 227654321 -> +56 2 2765 4321 (Santiago)
// y 412234455 -> +56 41 223 4455 (regiones, codigo de area de 2 digitos)
function formatearTelefono(valor) {
    let digitos = valor.replace(/\D/g, '');

    // El +56 ya escrito o pegado no cuenta como parte del numero
    if (valor.trim().indexOf('+56') === 0 || (digitos.length == 11 && digitos.indexOf('56') === 0)) {
        digitos = digitos.substring(2);
    }

    digitos = digitos.substring(0, 9);

    if (digitos == '') {
        return '';
    }

    // Celular, Santiago o un numero que aun no se sabe: un digito de codigo
    let partes = [digitos.substring(0, 1), digitos.substring(1, 5), digitos.substring(5, 9)];

    // Regiones: codigo de area de dos digitos
    if (/^[3-8]/.test(digitos)) {
        partes = [digitos.substring(0, 2), digitos.substring(2, 5), digitos.substring(5, 9)];
    }

    return '+56 ' + partes.filter(function (parte) {
        return parte != '';
    }).join(' ');
}

function telefonoValido(valor) {
    return /^\+56 [29] \d{4} \d{4}$/.test(valor) || /^\+56 [3-8]\d \d{3} \d{4}$/.test(valor);
}

// Marca el campo como invalido y bloquea el envio del formulario con el mensaje dado
function marcarCampo(campo, mensaje) {
    campo.setCustomValidity(mensaje);
    $(campo).toggleClass('is-invalid', mensaje != '');
}

$(function () {
    $(document).on('input', '[data-formato="rut"]', function () {
        this.value = formatearRut(this.value);
        marcarCampo(this, '');
    });

    $(document).on('blur', '[data-formato="rut"]', function () {
        if (this.value != '' && !rutValido(this.value)) {
            marcarCampo(this, 'El RUT no es válido. Revise el dígito verificador.');
        }
    });

    $(document).on('input', '[data-formato="telefono"]', function () {
        this.value = formatearTelefono(this.value);
        marcarCampo(this, '');
    });

    $(document).on('blur', '[data-formato="telefono"]', function () {
        if (this.value != '' && !telefonoValido(this.value)) {
            marcarCampo(this, 'Debe tener 9 dígitos y empezar con 2 a 9. Ej: +56 9 1234 5678, +56 2 2765 4321 o +56 41 223 4455.');
        }
    });

    // Formato inicial de los valores que vienen del servidor
    $('[data-formato="rut"]').each(function () {
        this.value = formatearRut(this.value);
    });
});

// En los filtros por fecha, "hasta" no puede ser menor que "desde"
$(function () {
    $(document).on('change', 'input[type="date"][name="desde"]', function () {
        const hasta = $(this).closest('form').find('input[type="date"][name="hasta"]');

        hasta.attr('min', this.value);

        if (hasta.val() != '' && this.value != '' && hasta.val() < this.value) {
            hasta.val(this.value);
        }
    });
});
