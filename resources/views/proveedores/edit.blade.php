@extends('layouts.admin')

@section('titulo', 'Editar proveedor')

@section('content')
    <div class="page-heading">
        <h3>Editar proveedor: {{ $proveedor->razon_social }}</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('proveedores.update', $proveedor) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('proveedores._form')

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('proveedores.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-success">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
