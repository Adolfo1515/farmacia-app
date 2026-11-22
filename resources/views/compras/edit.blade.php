@extends('layouts.admin')

@section('titulo', 'Editar orden de compra')

@section('content')
    <div class="page-heading">
        <h3>Editar orden {{ $compra->numero }}</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('compras.update', $compra) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @include('compras._form')

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('compras.show', $compra) }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
