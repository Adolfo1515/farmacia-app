@extends('layouts.admin')

@section('titulo', 'Editar cliente')

@section('content')
    <div class="page-heading">
        <h3>Editar cliente: {{ $cliente->nombre }}</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('clientes.update', $cliente) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('clientes._form')

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('clientes.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
