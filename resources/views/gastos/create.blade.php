@extends('layouts.app')
@push('styles')
    <!-- Bootstrap CSS -->
        <!-- Font Awesome -->
        <!-- CSS personalizado para productos -->
@endpush
{{-- BOTÓN ATRÁS (opcional) --}}
@section('header-back')
<button class="btn-header-back" onclick="history.back()">
    <i data-lucide="chevron-left" width="15" height="15" stroke-width="1.85" class="dz-icon"></i>
</button>
@endsection

{{-- TÍTULO --}}
@section('header-title')
Nuevo Gasto
@endsection

{{-- BOTONES DERECHA --}}
@section('header-buttons')
{{-- vacio --}}
@endsection

@section('content')
<div class="container-fluid px-3">
    <div class="card ui-card container-card my-4 mx-auto" style="max-width: 900px;">
        <div class="card-header text-center pt-4">
            <h4 class="mb-0 fw-semibold">
                <i data-lucide="banknote" width="15" height="15" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>
                Registrar Gasto
            </h4>
        </div>
        <div class="card-body px-4 pb-4">

            <form action="{{ route('gastos.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Usuario</label>
                    <input type="text"
                        class="form-control"
                        value="{{ auth()->user()->nombre }}"
                        disabled>

                    <input type="hidden"
                        name="usuario_id"
                        value="{{ auth()->id() }}">
                </div>

                <div class="mb-3">
                    <label>Descripción:</label>
                    <input type="text" name="descripcion" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Monto (S/):</label>
                    <input type="number" name="monto" class="form-control" step="0.01" min="0.01" required>
                </div>

                <div class="mb-3">
                    <label>Fecha:</label>
                    <input type="datetime-local" name="fecha" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Método de pago</label>
                    <select name="metodo_pago" class="form-select" required>
                        <option value="">Seleccione un método</option>
                        <option value="efectivo">Efectivo</option>
                        <option value="yape">Yape</option>
                        <option value="plin">Plin</option>
                        <option value="transferencia">Transferencia</option>
                        <option value="tarjeta">Tarjeta</option>
                    </select>
                </div>

                <button type="submit" class="btn-soft btn-soft-success px-4">
                    <i data-lucide="save" width="15" height="15" stroke-width="1.85" class="dz-icon"></i> Registrar gasto
                </button>
                <a href="{{ route('gastos.index') }}" class="btn-soft btn-soft-info">Cancelar</a>
            </form>
        </div>
    </div>
</div>
@endsection
