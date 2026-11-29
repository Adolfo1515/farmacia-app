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
                        <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                            <span class="fs-5 fw-bold">Total</span>
                            <span class="fs-3 fw-bold" id="total">$0</span>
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
                    celdaNombre.append(
                        $('<small class="text-muted">').text(linea.principio_activo + ' · ' + linea.laboratorio + ' · Stock: ' + linea.stock + ' ')
                    );
                    celdaNombre.append($('<span class="badge">').addClass(linea.color_condicion).text(linea.nombre_condicion));

                    if (linea.condicion == 'receta') {
                        celdaNombre.append($('<div class="small text-success mt-1">').html('<i class="bi bi-check2"></i> Receta verificada'));
                    }

                    if (linea.condicion == 'receta_retenida') {
                        const grupo = $('<div class="input-group input-group-sm mt-1" style="max-width: 260px;">');
                        grupo.append('<span class="input-group-text">N° receta</span>');
                        grupo.append(
                            $('<input type="text" class="form-control input-receta" maxlength="30">')
                                .attr('data-i', i)
                                .val(linea.numero_receta)
                        );
                        celdaNombre.append(grupo);
                    }

                    const inputCantidad = $('<input type="number" class="form-control input-cantidad" min="1" step="1">')
                        .attr('max', linea.stock)
                        .attr('data-i', i)
                        .val(linea.cantidad);

                    const botonQuitar = $('<button type="button" class="btn btn-sm btn-danger btn-quitar" title="Quitar">')
                        .attr('data-i', i)
                        .html('<i class="bi bi-trash"></i>');

                    const fila = $('<tr>');
                    fila.append(celdaNombre);
                    fila.append($('<td class="text-end align-middle">').text(formatoPesos(linea.precio)));
                    fila.append($('<td class="align-middle">').append(inputCantidad));
                    fila.append($('<td class="text-end align-middle">').text(formatoPesos(subtotal)));
                    fila.append($('<td class="align-middle">').append(botonQuitar));

                    tbody.append(fila);
                });

                $('#total').text(formatoPesos(total));
                $('#total-unidades').text(unidades);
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
                        inputAttributes: { maxlength: 30, autocomplete: 'off' },
                        showCancelButton: true,
                        confirmButtonColor: '#435ebe',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Agregar',
                        cancelButtonText: 'No agregar',
                        allowOutsideClick: false,
                        returnFocus: false,
                        inputValidator: function (valor) {
                            if (!valor || valor.trim() == '') {
                                return 'Debe ingresar el número de receta.';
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
                    delay: 250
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
                    delay: 250
                }
            }).on('select2:close', enfocarCodigo);

            // Cantidad editable, entre 1 y el stock disponible
            $('#tabla-carrito').on('change', '.input-cantidad', function () {
                const linea = carrito[$(this).data('i')];
                let cantidad = parseInt($(this).val());

                if (isNaN(cantidad) || cantidad < 1) {
                    cantidad = 1;
                }

                if (cantidad > linea.stock) {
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
            });

            // Enter en la cantidad vuelve al campo de escaneo
            $('#tabla-carrito').on('keydown', '.input-cantidad, .input-receta', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $(this).trigger('change');
                    enfocarCodigo();
                }
            });

            $('#tabla-carrito').on('input', '.input-receta', function () {
                carrito[$(this).data('i')].numero_receta = $(this).val().trim();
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
                        carrito = [];
                        $('#cliente_id').val(null).trigger('change');
                        dibujarCarrito();
                    }

                    enfocarCodigo();
                });
            });

            // Datos que se enviaran al guardar la venta
            function datosVenta() {
                return {
                    cliente_id: $('#cliente_id').val(),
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

                // El guardado de la venta se agrega en la parte 3.2 enviando datosVenta()
                aviso('info', 'Venta lista', 'El registro de la venta aún no está habilitado.');
            });

            dibujarCarrito();
            enfocarCodigo();
        });
    </script>
@endpush
