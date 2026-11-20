@extends('layouts.admin')

@section('titulo', 'Nuevo medicamento')

@section('content')
    <div class="page-heading">
        <h3>Nuevo medicamento</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('productos.store') }}" method="POST">
                    @csrf

                    @include('productos._form', ['producto' => null])

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('productos.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
