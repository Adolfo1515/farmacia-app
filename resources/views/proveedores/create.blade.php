@extends('layouts.admin')

@section('titulo', 'Nuevo proveedor')

@section('content')
    <div class="page-heading">
        <h3>Nuevo proveedor</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('proveedores.store') }}" method="POST">
                    @csrf

                    @include('proveedores._form', ['proveedor' => null])

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('proveedores.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
