@extends('layouts.login')

@section('content')
    <div id="auth">
        <div class="row h-100 g-0 justify-content-center align-items-center">
            <div class="col-xl-4 col-lg-5 col-md-7 col-12">
                <div id="auth-left" class="px-4 px-lg-5 py-5">
                    <div class="logo-farmacia logo-login mb-5 mx-auto">
                        <img src="{{ asset('img/logo.png') }}" alt="{{ config('farmacia.nombre') }}">
                    </div>

                    <h1 class="auth-title">Iniciar sesión</h1>
                    <p class="auth-subtitle mb-5">Ingrese su correo y contraseña para continuar.</p>

                    <form method="POST" action="{{ route('login.store') }}">
                        @csrf

                        <div class="form-group position-relative has-icon-left mb-4">
                            <input type="email" name="email" id="email"
                                class="form-control form-control-xl @error('email') is-invalid @enderror"
                                value="{{ old('email') }}" placeholder="Correo electrónico" required autofocus>
                            <div class="form-control-icon">
                                <i class="bi bi-envelope"></i>
                            </div>
                            @error('email')
                                <span class="invalid-feedback d-block">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="form-group position-relative has-icon-left mb-4">
                            <input type="password" name="password" id="password"
                                class="form-control form-control-xl @error('password') is-invalid @enderror"
                                placeholder="Contraseña" required>
                            <div class="form-control-icon">
                                <i class="bi bi-shield-lock"></i>
                            </div>
                            @error('password')
                                <span class="invalid-feedback d-block">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-block btn-lg shadow-lg mt-4">
                            Ingresar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
