@extends('layouts.admin')

@section('titulo', 'Editar usuario')

@section('content')
    <div class="page-heading">
        <h3>Editar usuario: {{ $usuario->name }}</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('usuarios.update', $usuario) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('usuarios._form')

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('usuarios.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
