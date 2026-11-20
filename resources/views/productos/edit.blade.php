@extends('layouts.admin')

@section('titulo', 'Editar medicamento')

@section('content')
    <div class="page-heading">
        <h3>Editar medicamento: {{ $producto->nombre }}</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('productos.update', $producto) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('productos._form')

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('productos.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
