@extends('layouts.admin')

@section('titulo', 'Nueva orden de compra')

@section('content')
    <div class="page-heading">
        <h3>Nueva orden de compra</h3>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('compras.store') }}" method="POST">
                    @csrf

                    @include('compras._form', ['compra' => null])

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('compras.index') }}" class="btn btn-light-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar orden</button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
