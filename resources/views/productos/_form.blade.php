{{-- Campos compartidos por crear y editar. $producto puede ser null al crear. --}}
<h6 class="text-muted mb-3">Identificación</h6>

<div class="row">
    <div class="col-md-3">
        <div class="form-group mb-3">
            <label for="codigo">SKU (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-hash"></i></span>
                <input type="text" name="codigo" id="codigo" class="form-control @error('codigo') is-invalid @enderror"
                    value="{{ old('codigo', $producto->codigo ?? '') }}" placeholder="MED-0001" maxlength="30" required>
            </div>
            @error('codigo')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group mb-3">
            <label for="codigo_barra">Código de barras EAN-13 (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                <input type="text" name="codigo_barra" id="codigo_barra"
                    class="form-control @error('codigo_barra') is-invalid @enderror"
                    value="{{ old('codigo_barra', $producto->codigo_barra ?? '') }}" placeholder="7800000000000"
                    maxlength="13" inputmode="numeric" pattern="\d{13}"
                    title="Debe tener 13 dígitos" required>
            </div>
            @error('codigo_barra')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="nombre">Nombre comercial (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-capsule"></i></span>
                <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror"
                    value="{{ old('nombre', $producto->nombre ?? '') }}" placeholder="Nombre con que se vende" maxlength="150" required>
            </div>
            @error('nombre')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="form-group mb-3">
            <label for="principio_activo">Principio activo (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-eyedropper"></i></span>
                <input type="text" name="principio_activo" id="principio_activo"
                    class="form-control @error('principio_activo') is-invalid @enderror"
                    value="{{ old('principio_activo', $producto->principio_activo ?? '') }}" placeholder="Ej. Paracetamol" maxlength="150"
                    required>
            </div>
            @error('principio_activo')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group mb-3">
            <label for="concentracion">Concentración</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-droplet-half"></i></span>
                <input type="text" name="concentracion" id="concentracion"
                    class="form-control @error('concentracion') is-invalid @enderror"
                    value="{{ old('concentracion', $producto->concentracion ?? '') }}" placeholder="Ej. 500 mg" maxlength="50">
            </div>
            @error('concentracion')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="forma_farmaceutica">Forma farmacéutica</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-box"></i></span>
                <input type="text" name="forma_farmaceutica" id="forma_farmaceutica" list="lista-formas"
                    class="form-control @error('forma_farmaceutica') is-invalid @enderror"
                    value="{{ old('forma_farmaceutica', $producto->forma_farmaceutica ?? '') }}" placeholder="Ej. Comprimido" maxlength="50">
                <datalist id="lista-formas">
                    @foreach ($formas as $forma)
                        <option value="{{ $forma }}">
                    @endforeach
                </datalist>
            </div>
            @error('forma_farmaceutica')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<h6 class="text-muted mb-3 mt-2">Clasificación</h6>

<div class="row">
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="categoria_id">Familia terapéutica (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-tags"></i></span>
                <select name="categoria_id" id="categoria_id" class="form-select @error('categoria_id') is-invalid @enderror" required>
                    <option value="">Seleccione...</option>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto->categoria_id ?? '') == $categoria->id)>
                            {{ $categoria->nombre }}{{ $categoria->estado ? '' : ' (inactiva)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('categoria_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="laboratorio_id">Laboratorio (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-building"></i></span>
                <select name="laboratorio_id" id="laboratorio_id"
                    class="form-select @error('laboratorio_id') is-invalid @enderror" required>
                    <option value="">Seleccione...</option>
                    @foreach ($laboratorios as $laboratorio)
                        <option value="{{ $laboratorio->id }}" @selected(old('laboratorio_id', $producto->laboratorio_id ?? '') == $laboratorio->id)>
                            {{ $laboratorio->nombre }}{{ $laboratorio->estado ? '' : ' (inactivo)' }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('laboratorio_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="condicion_venta">Condición de venta (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-file-earmark-medical"></i></span>
                <select name="condicion_venta" id="condicion_venta"
                    class="form-select @error('condicion_venta') is-invalid @enderror" required>
                    @foreach ($condiciones as $valor => $nombre)
                        <option value="{{ $valor }}" @selected(old('condicion_venta', $producto->condicion_venta ?? 'directa') == $valor)>
                            {{ $nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('condicion_venta')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<h6 class="text-muted mb-3 mt-2">Precios y stock</h6>

<div class="row">
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="costo_neto">Costo neto (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                <input type="number" name="costo_neto" id="costo_neto" min="0" max="9999999" step="1" required
                    class="form-control @error('costo_neto') is-invalid @enderror"
                    value="{{ old('costo_neto', isset($producto) ? (int) $producto->costo_neto : '') }}" placeholder="Sin IVA">
            </div>
            @error('costo_neto')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="precio_venta">Precio de venta (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-cash"></i></span>
                <input type="number" name="precio_venta" id="precio_venta" min="1" max="9999999" step="1" required
                    class="form-control @error('precio_venta') is-invalid @enderror"
                    value="{{ old('precio_venta', isset($producto) ? (int) $producto->precio_venta : '') }}" placeholder="IVA incluido">
            </div>
            @error('precio_venta')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="stock_minimo">Stock mínimo (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-exclamation-triangle"></i></span>
                <input type="number" name="stock_minimo" id="stock_minimo" min="0" max="100000" step="1" required
                    class="form-control @error('stock_minimo') is-invalid @enderror"
                    value="{{ old('stock_minimo', $producto->stock_minimo ?? 0) }}">
            </div>
            @error('stock_minimo')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

@push('scripts')
    <script>
        $(function () {
            // El precio de venta no puede ser menor que el costo neto
            function ajustarMinimoPrecio() {
                const costo = parseInt($('#costo_neto').val()) || 0;
                $('#precio_venta').attr('min', Math.max(costo, 1));
            }

            $('#costo_neto').on('input', ajustarMinimoPrecio);
            ajustarMinimoPrecio();
        });
    </script>
@endpush
