{{-- Campos compartidos por crear y editar. $cliente puede ser null al crear. --}}
<div class="row">
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="rut">RUT (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                <input type="text" name="rut" id="rut" class="form-control @error('rut') is-invalid @enderror"
                    value="{{ old('rut', $cliente->rut_formateado ?? '') }}" placeholder="12.345.678-5" maxlength="12"
                    data-formato="rut" required>
            </div>
            @error('rut')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-8">
        <div class="form-group mb-3">
            <label for="nombre">Nombre (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror"
                    value="{{ old('nombre', $cliente->nombre ?? '') }}" placeholder="Nombre y apellido" maxlength="150"
                    pattern="[\p{L} '.\-]+" title="Solo letras, espacios, apóstrofo, guion y punto" required>
            </div>
            @error('nombre')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group mb-3">
            <label for="telefono">Teléfono</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                <input type="text" name="telefono" id="telefono"
                    class="form-control @error('telefono') is-invalid @enderror"
                    value="{{ old('telefono', $cliente->telefono ?? '') }}" placeholder="+56 9 1234 5678" maxlength="15"
                    data-formato="telefono">
            </div>
            @error('telefono')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-8">
        <div class="form-group mb-3">
            <label for="email">Correo electrónico</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email', $cliente->email ?? '') }}" placeholder="correo@ejemplo.cl" maxlength="100">
            </div>
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
