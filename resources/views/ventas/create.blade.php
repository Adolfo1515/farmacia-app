@extends('layouts.admin')

@section('titulo', 'Punto de venta')

@section('content')
    <div class="page-heading">
        <h3>Punto de venta</h3>
        <p class="text-subtitle text-muted">Escanee el código de barras o busque el medicamento por nombre o principio activo.</p>
    </div>

    <section class="section">
        <div class="row">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="codigo" class="form-label">Código de barras</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                                    <input type="text" id="codigo" class="form-control" placeholder="Escanee o escriba y presione Enter"
                                        autocomplete="off" autofocus>
                                </div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label for="buscar-producto" class="form-label">Nombre o principio activo</label>
                                <select id="buscar-producto" class="form-select"></select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header pb-0">
                        <h5 class="card-title mb-0">Detalle de la venta</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table mb-0" id="tabla-carrito">
                                <thead>
                                    <tr>
                                        <th>Medicamento</th>
                                        <th style="width: 120px;" class="text-end">Precio</th>
                                        <th style="width: 120px;">Cantidad</th>
                                        <th style="width: 130px;" class="text-end">Subtotal</th>
                                        <th style="width: 50px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <div class="form-group mb-0">
                            <label for="cliente_id" class="form-label">Cliente (opcional)</label>
                            <select id="cliente_id" class="form-select"></select>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Productos</span>
                            <span id="total-unidades">0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Neto</span>
                            <span id="neto">$0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">IVA (19%)</span>
                            <span id="iva">$0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-3">
                            <span class="fs-5 fw-bold">Total</span>
                            <span class="fs-3 fw-bold" id="total">$0</span>
                        </div>

                        <div class="form-group mb-3">
                            <label for="medio_pago" class="form-label">Medio de pago</label>
                            <select id="medio_pago" class="form-select">
                                @foreach ($mediosPago as $valor => $nombre)
                                    <option value="{{ $valor }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="bloque-efectivo">
                            <div class="form-group mb-2">
                                <label for="monto_recibido" class="form-label">Monto recibido</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" id="monto_recibido" class="form-control" min="0" max="99999999" step="1" autocomplete="off">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <span class="fw-bold">Vuelto</span>
                                <span class="fs-4 fw-bold" id="vuelto">$0</span>
                            </div>
                        </div>

                        <button type="button" class="btn btn-primary w-100 mb-2" id="btn-confirmar">
                            <i class="bi bi-check-circle"></i> Confirmar venta
                        </button>
                        <button type="button" class="btn btn-light-secondary w-100" id="btn-cancelar">
                            <i class="bi bi-x-circle"></i> Cancelar venta
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/extensions/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/extensions/select2/css/select2-bootstrap-5-theme.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/extensions/select2/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/extensions/select2/js/i18n/es.js') }}"></script>
    <script>
        $(function () {
            // Detalle de la venta en memoria. Cada linea: datos del medicamento + cantidad y numero de receta
            let carrito = [];
            let buscando = false;
            let guardando = false;
            let totalVenta = 0;

            function formatoPesos(valor) {
                return '$' + Math.round(valor).toLocaleString('es-CL');
            }

            function enfocarCodigo() {
                $('#codigo').focus();
            }

            function aviso(icono, titulo, texto) {
                Swal.fire({
                    icon: icono,
                    title: titulo,
                    text: texto || '',
                    returnFocus: false
                }).then(enfocarCodigo);
            }

            function buscarEnCarrito(id) {
                return carrito.find(function (linea) {
                    return linea.id == id;
                });
            }

            function textoStock(stock, cantidad) {
                return 'Disponible: ' + stock + ' · Quedan: ' + (stock - cantidad);
            }

            // Vista previa FEFO: reparte la cantidad entre los lotes, primero el que vence antes.
            // Solo es informativa; al confirmar el servidor vuelve a asignar los lotes (RF-014)
            function textoLotes(lotes, cantidad) {
                const partes = [];
                let pendiente = isNaN(cantidad) ? 0 : cantidad;

                lotes.forEach(function (lote) {
                    if (pendiente <= 0) {
                        return;
                    }

                    const sacar = Math.min(pendiente, lote.stock);
                    partes.push('Lote ' + lote.numero_lote + ' (vence ' + lote.vencimiento + '): ' + sacar + ' u');
                    pendiente -= sacar;
                });

                if (pendiente > 0) {
                    partes.push('Faltan ' + pendiente + ' u');
                }

                return partes.join(' · ');
            }

            // Vuelve a consultar el stock disponible de una linea (lotes activos y sin vencer)
            function refrescarStock(linea) {
                return $.get('{{ route('ventas.producto') }}', { codigo: linea.codigo_barra })
                    .done(function (producto) {
                        linea.stock = producto.stock;
                        linea.lotes = producto.lotes;
                    });
            }

            // Dibuja la tabla del detalle y los totales
            function dibujarCarrito() {
                const tbody = $('#tabla-carrito tbody').empty();
                let total = 0;
                let unidades = 0;

                if (carrito.length == 0) {
                    tbody.append('<tr><td colspan="5" class="text-center text-muted py-4">Aún no hay medicamentos en la venta.</td></tr>');
                }

                carrito.forEach(function (linea, i) {
                    const subtotal = linea.precio * linea.cantidad;
                    total += subtotal;
                    unidades += linea.cantidad;

                    const celdaNombre = $('<td>');
                    celdaNombre.append($('<div>').text(linea.nombre));
                    celdaNombre.append($('<small class="text-muted">').text(linea.codigo + ' · ' + linea.principio_activo + ' · ' + linea.laboratorio + ' · '));
                    celdaNombre.append($('<small class="text-muted texto-stock">').attr('data-i', i).text(textoStock(linea.stock, linea.cantidad)));
                    celdaNombre.append(' ');
                    celdaNombre.append($('<span class="badge">').addClass(linea.color_condicion).text(linea.nombre_condicion));

                    // Lotes que se usaran en orden FEFO
                    celdaNombre.append(
                        $('<div class="small texto-lotes">')
                            .attr('data-i', i)
                            .toggleClass('text-muted', linea.cantidad <= linea.stock)
                            .toggleClass('text-danger', linea.cantidad > linea.stock)
                            .text(textoLotes(linea.lotes, linea.cantidad))
                    );

                    if (linea.condicion == 'receta') {
                        celdaNombre.append($('<div class="small text-success mt-1">').html('<i class="bi bi-check2"></i> Receta verificada'));
                    }

                    if (linea.condicion == 'receta_retenida') {
                        const grupo = $('<div class="input-group input-group-sm mt-1" style="max-width: 260px;">');
                        grupo.append('<span class="input-group-text">N° receta</span>');
                        grupo.append(
                            $('<input type="text" class="form-control input-receta" maxlength="30" inputmode="numeric" pattern="[0-9]{1,30}">')
                                .attr('data-i', i)
                                .val(linea.numero_receta)
                        );
                        celdaNombre.append(grupo);
                    }

                    const inputCantidad = $('<input type="number" class="form-control input-cantidad" min="1" step="1">')
                        .attr('max', linea.stock)
                        .attr('data-i', i)
                        .val(linea.cantidad);

                    // Aviso bajo la cantidad cuando supera el stock disponible
                    const avisoCantidad = $('<div class="invalid-feedback aviso-cantidad">').text('máx. ' + linea.stock);

                    if (linea.cantidad > linea.stock) {
                        inputCantidad.addClass('is-invalid');
                    }

                    const botonQuitar = $('<button type="button" class="btn btn-sm btn-danger btn-quitar" title="Quitar">')
                        .attr('data-i', i)
                        .html('<i class="bi bi-trash"></i>');

                    const fila = $('<tr>');
                    fila.append(celdaNombre);
                    fila.append($('<td class="text-end align-middle">').text(formatoPesos(linea.precio)));
                    fila.append($('<td class="align-middle">').append(inputCantidad, avisoCantidad));
                    fila.append($('<td class="text-end align-middle">').text(formatoPesos(subtotal)));
                    fila.append($('<td class="align-middle">').append(botonQuitar));

                    tbody.append(fila);
                });

                // Precios con IVA incluido
                const neto = Math.round(total / 1.19);

                totalVenta = total;
                $('#neto').text(formatoPesos(neto));
                $('#iva').text(formatoPesos(total - neto));
                $('#total').text(formatoPesos(total));
                $('#total-unidades').text(unidades);
                calcularVuelto();
            }

            // Vuelto del pago en efectivo (RF-017)
            function calcularVuelto() {
                const recibido = parseInt($('#monto_recibido').val());

                if (isNaN(recibido) || recibido < totalVenta) {
                    $('#vuelto').text('$0').toggleClass('text-danger', !isNaN(recibido));
                    return;
                }

                $('#vuelto').text(formatoPesos(recibido - totalVenta)).removeClass('text-danger');
            }

            function sumarLinea(producto, numeroReceta) {
                const linea = Object.assign({}, producto);
                linea.cantidad = 1;
                linea.numero_receta = numeroReceta || '';

                carrito.push(linea);
                dibujarCarrito();
                enfocarCodigo();
            }

            // Agrega un medicamento al detalle validando stock y receta (RF-013, RF-015)
            function agregarProducto(producto) {
                const existente = buscarEnCarrito(producto.id);

                if (producto.stock <= 0) {
                    aviso('warning', 'Sin stock disponible', producto.nombre + ' no tiene unidades en lotes activos.');
                    return;
                }

                // Si ya esta en el detalle solo se suma una unidad; la receta ya se verifico
                if (existente) {
                    existente.stock = producto.stock;
                    existente.lotes = producto.lotes;

                    if (existente.cantidad + 1 > producto.stock) {
                        aviso('warning', 'Stock insuficiente', 'Solo hay ' + producto.stock + ' unidades disponibles de ' + producto.nombre + '.');
                        return;
                    }

                    existente.cantidad++;
                    dibujarCarrito();
                    enfocarCodigo();
                    return;
                }

                if (producto.condicion == 'receta') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Requiere receta médica',
                        text: 'Verifique que el cliente presente la receta médica de ' + producto.nombre + ' antes de agregarlo.',
                        showCancelButton: true,
                        confirmButtonColor: '#435ebe',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Receta verificada',
                        cancelButtonText: 'No agregar',
                        allowOutsideClick: false,
                        returnFocus: false
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            sumarLinea(producto);
                        } else {
                            enfocarCodigo();
                        }
                    });
                    return;
                }

                if (producto.condicion == 'receta_retenida') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Receta retenida',
                        text: producto.nombre + ' requiere receta retenida. Verifique la receta, retenga el original e ingrese su número.',
                        input: 'text',
                        inputLabel: 'Número de receta',
                        inputAttributes: { maxlength: 30, autocomplete: 'off', inputmode: 'numeric', pattern: '[0-9]{1,30}' },
                        showCancelButton: true,
                        confirmButtonColor: '#435ebe',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Agregar',
                        cancelButtonText: 'No agregar',
                        allowOutsideClick: false,
                        returnFocus: false,
                        didOpen: function () {
                            // Solo digitos en el numero de receta
                            $(Swal.getInput()).on('input', function () {
                                $(this).val($(this).val().replace(/\D/g, ''));
                            });
                        },
                        inputValidator: function (valor) {
                            if (!valor || valor.trim() == '') {
                                return 'Debe ingresar el número de receta.';
                            }

                            if (!/^[0-9]{1,30}$/.test(valor.trim())) {
                                return 'El número de receta debe tener solo números.';
                            }
                        }
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            sumarLinea(producto, result.value.trim());
                        } else {
                            enfocarCodigo();
                        }
                    });
                    return;
                }

                sumarLinea(producto);
            }

            // Lector USB: escribe el codigo y envia Enter
            $('#codigo').on('keydown', function (e) {
                if (e.key !== 'Enter') {
                    return;
                }

                e.preventDefault();

                const codigo = $(this).val().trim();
                $(this).val('');

                if (codigo == '' || buscando) {
                    return;
                }

                buscando = true;

                $.get('{{ route('ventas.producto') }}', { codigo: codigo })
                    .done(function (producto) {
                        agregarProducto(producto);
                    })
                    .fail(function (xhr) {
                        if (xhr.status == 404 || xhr.status == 422) {
                            aviso('warning', 'Producto no encontrado', xhr.responseJSON.mensaje);
                        } else {
                            aviso('error', 'No se pudo buscar el producto', 'Intente nuevamente.');
                        }
                    })
                    .always(function () {
                        buscando = false;
                    });
            });

            // Busqueda por nombre o principio activo
            $('#buscar-producto').select2({
                theme: 'bootstrap-5',
                language: 'es',
                width: '100%',
                placeholder: 'Ej. Paracetamol',
                minimumInputLength: 2,
                ajax: {
                    url: '{{ route('ventas.productos') }}',
                    dataType: 'json',
                    delay: 250,
                    // Sin cache: cada busqueda consulta al servidor y trae los datos actuales
                    cache: false
                }
            }).on('select2:select', function (e) {
                const producto = e.params.data;

                $(this).val(null).trigger('change');
                agregarProducto(producto);
            }).on('select2:close', function () {
                if (!Swal.isVisible()) {
                    enfocarCodigo();
                }
            });

            // Cliente opcional por RUT o nombre
            $('#cliente_id').select2({
                theme: 'bootstrap-5',
                language: 'es',
                width: '100%',
                placeholder: 'Buscar por RUT o nombre',
                allowClear: true,
                ajax: {
                    url: '{{ route('ventas.clientes') }}',
                    dataType: 'json',
                    delay: 250,
                    // Sin cache: cada busqueda consulta al servidor y trae los datos actuales
                    cache: false
                }
            }).on('select2:close', enfocarCodigo);

            // Mientras se escribe la cantidad se marca si supera el stock disponible
            $('#tabla-carrito').on('input', '.input-cantidad', function () {
                const i = $(this).data('i');
                const linea = carrito[i];
                const cantidad = parseInt($(this).val());
                const invalida = isNaN(cantidad) || cantidad < 1 || cantidad > linea.stock;

                $(this).toggleClass('is-invalid', invalida);
                $(this).siblings('.aviso-cantidad').text(cantidad > linea.stock ? 'máx. ' + linea.stock : 'mín. 1');

                if (!isNaN(cantidad)) {
                    $('.texto-stock[data-i="' + i + '"]').text(textoStock(linea.stock, cantidad));
                    $('.texto-lotes[data-i="' + i + '"]')
                        .toggleClass('text-muted', cantidad <= linea.stock)
                        .toggleClass('text-danger', cantidad > linea.stock)
                        .text(textoLotes(linea.lotes, cantidad));
                }
            });

            // Deja la cantidad entre 1 y el stock disponible de la linea
            function ajustarCantidad(linea, cantidad) {
                if (isNaN(cantidad) || cantidad < 1) {
                    cantidad = 1;
                }

                if (linea.stock > 0 && cantidad > linea.stock) {
                    cantidad = linea.stock;
                    Swal.fire({
                        position: 'top-end',
                        icon: 'warning',
                        title: 'Solo hay ' + linea.stock + ' unidades disponibles.',
                        showConfirmButton: false,
                        timer: 3000,
                        toast: true
                    });
                }

                linea.cantidad = cantidad;
                dibujarCarrito();
            }

            // Cantidad editable: se ajusta al stock conocido y luego se vuelve a revisar con el stock actual
            $('#tabla-carrito').on('change', '.input-cantidad', function () {
                const linea = carrito[$(this).data('i')];

                ajustarCantidad(linea, parseInt($(this).val()));

                const stockAntes = linea.stock;

                // Solo se vuelve a dibujar si el stock cambio desde que se agrego
                refrescarStock(linea).done(function () {
                    if (linea.stock != stockAntes) {
                        ajustarCantidad(linea, linea.cantidad);
                    }
                });
            });

            // Enter en la cantidad vuelve al campo de escaneo
            $('#tabla-carrito').on('keydown', '.input-cantidad, .input-receta', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $(this).trigger('change');
                    enfocarCodigo();
                }
            });

            // El numero de receta solo admite digitos (RF-015)
            $('#tabla-carrito').on('input', '.input-receta', function () {
                const valor = $(this).val().replace(/\D/g, '');

                $(this).val(valor);
                carrito[$(this).data('i')].numero_receta = valor;
            });

            $('#tabla-carrito').on('click', '.btn-quitar', function () {
                carrito.splice($(this).data('i'), 1);
                dibujarCarrito();
                enfocarCodigo();
            });

            $('#btn-cancelar').on('click', function () {
                if (carrito.length == 0) {
                    enfocarCodigo();
                    return;
                }

                Swal.fire({
                    title: '¿Cancelar la venta?',
                    text: 'Se quitarán todos los medicamentos del detalle.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#435ebe',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, cancelar',
                    cancelButtonText: 'Volver',
                    returnFocus: false
                }).then(function (result) {
                    if (result.isConfirmed) {
                        limpiarVenta();
                    }

                    enfocarCodigo();
                });
            });

            // Deja la pantalla lista para la siguiente venta
            function limpiarVenta() {
                carrito = [];
                $('#buscar-producto').val(null).trigger('change');
                $('#cliente_id').val(null).trigger('change');
                $('#medio_pago').val('efectivo').trigger('change');
                $('#monto_recibido').val('');
                dibujarCarrito();
            }

            $('#medio_pago').on('change', function () {
                $('#bloque-efectivo').toggle($(this).val() == 'efectivo');
            });

            $('#monto_recibido').on('input', calcularVuelto);

            // Enter en el monto recibido confirma la venta
            $('#monto_recibido').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $('#btn-confirmar').trigger('click');
                }
            });

            // Datos que se envian al guardar la venta
            function datosVenta() {
                return {
                    cliente_id: $('#cliente_id').val(),
                    medio_pago: $('#medio_pago').val(),
                    monto_recibido: $('#medio_pago').val() == 'efectivo' ? $('#monto_recibido').val() : null,
                    detalle: carrito.map(function (linea) {
                        return {
                            producto_id: linea.id,
                            cantidad: linea.cantidad,
                            numero_receta: linea.numero_receta
                        };
                    })
                };
            }

            $('#btn-confirmar').on('click', function () {
                if (carrito.length == 0) {
                    aviso('info', 'La venta no tiene medicamentos.');
                    return;
                }

                // No se confirma una cantidad mayor al stock disponible (RF-013)
                const sobreStock = carrito.findIndex(function (linea) {
                    return linea.cantidad > linea.stock;
                });

                if (sobreStock >= 0) {
                    const linea = carrito[sobreStock];

                    Swal.fire({
                        icon: 'warning',
                        title: 'Stock insuficiente',
                        text: 'De ' + linea.nombre + ' hay ' + linea.stock + ' unidades disponibles. Ajuste la cantidad o quite el medicamento.',
                        returnFocus: false
                    }).then(function () {
                        $('.input-cantidad[data-i="' + sobreStock + '"]').focus();
                    });
                    return;
                }

                // Receta retenida: no se confirma sin el numero de receta (RF-015)
                const sinReceta = carrito.findIndex(function (linea) {
                    return linea.condicion == 'receta_retenida' && linea.numero_receta == '';
                });

                if (sinReceta >= 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Falta el número de receta',
                        text: 'Ingrese el número de receta de ' + carrito[sinReceta].nombre + '.',
                        returnFocus: false
                    }).then(function () {
                        $('.input-receta[data-i="' + sinReceta + '"]').focus();
                    });
                    return;
                }

                // Efectivo: el monto recibido no puede ser menor al total (RF-017)
                if ($('#medio_pago').val() == 'efectivo') {
                    const recibido = parseInt($('#monto_recibido').val());

                    if (isNaN(recibido) || recibido < totalVenta) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Monto insuficiente',
                            text: 'El monto recibido no puede ser menor al total de ' + formatoPesos(totalVenta) + '.',
                            returnFocus: false
                        }).then(function () {
                            $('#monto_recibido').focus();
                        });
                        return;
                    }
                }

                guardarVenta();
            });

            // Registra la venta (RF-016). El servidor asigna los lotes por FEFO y entrega el folio
            function guardarVenta() {
                if (guardando) {
                    return;
                }

                guardando = true;
                $('#btn-confirmar').prop('disabled', true);

                $.ajax({
                    url: '{{ route('ventas.store') }}',
                    type: 'POST',
                    data: JSON.stringify(datosVenta()),
                    contentType: 'application/json',
                    dataType: 'json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
                })
                    .done(function (venta) {
                        let texto = 'Total: ' + formatoPesos(venta.total) + ' · ' + venta.medio_pago;

                        if (venta.monto_recibido !== null) {
                            texto += '<br>Recibido: ' + formatoPesos(venta.monto_recibido)
                                + '<br><span class="fs-4 fw-bold">Vuelto: ' + formatoPesos(venta.vuelto) + '</span>';
                        }

                        limpiarVenta();

                        // Comprobante de 80 mm en una ventana aparte (RF-018)
                        window.open(venta.comprobante, 'comprobante', 'width=420,height=700');

                        Swal.fire({
                            icon: 'success',
                            title: 'Venta folio N° ' + venta.folio,
                            html: texto,
                            showDenyButton: true,
                            confirmButtonColor: '#435ebe',
                            denyButtonColor: '#6c757d',
                            confirmButtonText: 'Siguiente venta',
                            denyButtonText: '<i class="bi bi-printer"></i> Comprobante',
                            returnFocus: false
                        }).then(function (result) {
                            // Si el navegador bloqueo la ventana, se puede abrir desde aqui
                            if (result.isDenied) {
                                window.open(venta.comprobante, 'comprobante', 'width=420,height=700');
                            }

                            enfocarCodigo();
                        });
                    })
                    .fail(function (xhr) {
                        if (xhr.status == 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            const errores = xhr.responseJSON.errors;
                            const primero = errores[Object.keys(errores)[0]][0];
                            aviso('warning', 'No se registró la venta', primero);

                            // El stock pudo cambiar por otra venta: se actualiza cada linea del detalle
                            $.when.apply($, carrito.map(refrescarStock)).always(dibujarCarrito);
                        } else {
                            aviso('error', 'No se registró la venta', 'Ocurrió un error y no se guardó nada. Intente nuevamente.');
                        }
                    })
                    .always(function () {
                        guardando = false;
                        $('#btn-confirmar').prop('disabled', false);
                    });
            }

            dibujarCarrito();
            enfocarCodigo();
        });
    </script>
@endpush
