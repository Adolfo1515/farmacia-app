{{-- Campos compartidos por crear y editar. $proveedor puede ser null al crear. --}}
<div class="row">
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="rut">RUT (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                <input type="text" name="rut" id="rut" class="form-control @error('rut') is-invalid @enderror"
                    value="{{ old('rut', $proveedor->rut_formateado ?? '') }}" placeholder="76.123.456-0" maxlength="12"
                    data-formato="rut" required>
            </div>
            @error('rut')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-5">
        <div class="form-group mb-3">
            <label for="razon_social">Razón social (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-building"></i></span>
                <input type="text" name="razon_social" id="razon_social"
                    class="form-control @error('razon_social') is-invalid @enderror"
                    value="{{ old('razon_social', $proveedor->razon_social ?? '') }}" placeholder="Nombre de la empresa" maxlength="150" required>
            </div>
            @error('razon_social')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group mb-3">
            <label for="tipo">Tipo (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-diagram-3"></i></span>
                <select name="tipo" id="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                    @foreach ($tipos as $valor => $nombre)
                        <option value="{{ $valor }}" @selected(old('tipo', $proveedor->tipo ?? 'drogueria') == $valor)>
                            {{ $nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('tipo')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="contacto">Contacto</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="contacto" id="contacto"
                    class="form-control @error('contacto') is-invalid @enderror"
                    value="{{ old('contacto', $proveedor->contacto ?? '') }}" placeholder="Nombre del ejecutivo" maxlength="100"
                    pattern="[\p{L} '.\-]+" title="Solo letras, espacios, apóstrofo, guion y punto">
            </div>
            @error('contacto')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="telefono">Teléfono</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                <input type="text" name="telefono" id="telefono"
                    class="form-control @error('telefono') is-invalid @enderror"
                    value="{{ old('telefono', $proveedor->telefono ?? '') }}" placeholder="+56 9 1234 5678" maxlength="15"
                    data-formato="telefono">
            </div>
            @error('telefono')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="email">Correo electrónico</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email', $proveedor->email ?? '') }}" placeholder="correo@ejemplo.cl" maxlength="100">
            </div>
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="form-group mb-3">
    <label for="direccion">Dirección</label>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
        <input type="text" name="direccion" id="direccion" class="form-control @error('direccion') is-invalid @enderror"
            value="{{ old('direccion', $proveedor->direccion ?? '') }}" placeholder="Calle, número y comuna" maxlength="255">
    </div>
    @error('direccion')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
