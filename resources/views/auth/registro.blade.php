@extends('layouts.layout')

@section('content')
    <div class="m-auto my-login my-registro">
        <form action="{{ route('confirmacionCuenta') }}" method="POST">
            @csrf
            <h1 class="titulo">Formulario de registro</h1>

            @if($errors->any())
                @foreach($errors->all() as $error)
                    <div class="alert alert-danger my-form-item">{{ $error }}</div>
                @endforeach
            @endif

            <div class="form-floating caja">
                <input id="nombre" type="text" class="form-control" name="nombre" value="{{ old('nombre') }}" placeholder="Nombre de usuario" required autofocus>
                <label for="nombre">Nombre de usuario</label>
            </div>
            <div class="form-floating caja">
                <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" placeholder="correo@ejemplo.com" required>
                <label for="email">Correo electrónico</label>
            </div>
            <div class="form-floating caja">
                <input id="password" type="password" class="form-control" name="password" placeholder="Contraseña" required>
                <label for="password">Contraseña</label>
            </div>
            <div class="form-floating caja">
                <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Repetir contraseña" required>
                <label for="password_confirmation">Repetir contraseña</label>
            </div>

            <button class="w-100 btn btn-success mt-3" type="submit">Crear cuenta</button>
        </form>
    </div>
@endsection
