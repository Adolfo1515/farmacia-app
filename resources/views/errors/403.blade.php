@extends('errors.layout')

@section('codigo', '403')
@section('titulo', 'Acceso denegado')
@section('mensaje', $exception->getMessage() ?: 'No tiene permiso para acceder a esta sección.')
