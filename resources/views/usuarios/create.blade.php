@extends('layouts.admin')

@section('titulo', 'Nuevo usuario')

@section('content')
    <div class="page-heading">
        <h3>Nuevo usuario</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('usuarios.store') }}" method="POST">
                    @csrf

                    @include('usuarios._form', ['usuario' => null])

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('usuarios.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
