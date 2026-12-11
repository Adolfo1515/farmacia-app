{{-- Campos del modal. $prefijo es "crear" o "editar"; los errores solo se muestran en el modal que se envio. --}}
@php
    $mostrarErrores = old('modal') == $prefijo;
@endphp

<div class="form-group mb-3">
    <label for="{{ $prefijo }}_nombre">Nombre (*)</label>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-tags"></i></span>
        <input type="text" name="nombre" id="{{ $prefijo }}_nombre"
            class="form-control {{ $mostrarErrores && $errors->has('nombre') ? 'is-invalid' : '' }}"
            value="{{ $mostrarErrores ? old('nombre') : '' }}" placeholder="Ej: Analgésicos" maxlength="100" required>
    </div>
    @if ($mostrarErrores)
        @error('nombre')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    @endif
</div>

<div class="form-group mb-0">
    <label for="{{ $prefijo }}_descripcion">Descripción</label>
    <textarea name="descripcion" id="{{ $prefijo }}_descripcion" rows="2"
        class="form-control {{ $mostrarErrores && $errors->has('descripcion') ? 'is-invalid' : '' }}"
        placeholder="Opcional" maxlength="255">{{ $mostrarErrores ? old('descripcion') : '' }}</textarea>
    @if ($mostrarErrores)
        @error('descripcion')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    @endif
</div>
