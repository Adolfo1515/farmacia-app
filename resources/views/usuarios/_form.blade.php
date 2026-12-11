{{-- Campos compartidos por crear y editar. $usuario puede ser null al crear. --}}
<div class="row">
    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="name">Nombre (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name', $usuario->name ?? '') }}" placeholder="Nombre y apellido" maxlength="100"
                    pattern="[\p{L} '.\-]+" title="Solo letras, espacios, apóstrofo, guion y punto" required>
            </div>
            @error('name')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="email">Correo electrónico (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email', $usuario->email ?? '') }}" placeholder="correo@ejemplo.cl" maxlength="100" required>
            </div>
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="rol">Rol (*)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                <select name="rol" id="rol" class="form-select @error('rol') is-invalid @enderror" required>
                    <option value="">-- Seleccione --</option>
                    @foreach ($roles as $valor => $nombre)
                        <option value="{{ $valor }}" @selected(old('rol', $usuario->rol ?? '') == $valor)>
                            {{ $nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            @error('rol')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="password">Contraseña {{ isset($usuario) ? '' : '(*)' }}</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-key"></i></span>
                <input type="password" name="password" id="password"
                    class="form-control @error('password') is-invalid @enderror" placeholder="Mínimo 8 caracteres" minlength="8"
                    {{ isset($usuario) ? '' : 'required' }}>
            </div>
            @isset($usuario)
                <small class="text-muted">Déjela en blanco para no cambiarla.</small>
            @endisset
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group mb-3">
            <label for="password_confirmation">Repetir contraseña</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control"
                    placeholder="Repita la contraseña" minlength="8">
            </div>
        </div>
    </div>
</div>
