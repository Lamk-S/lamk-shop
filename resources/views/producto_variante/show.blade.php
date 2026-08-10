@extends('layouts.app')
@section('title', 'Detalle de Variante')

@section('content')
@php
    $producto = $productoVariante->loadMissing(['producto.marca', 'talla'])->producto;
    $marca = $producto?->marca;
    $estadoActivo = !$productoVariante->trashed() && (int) $productoVariante->estado === 1;
@endphp

<div class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 mx-auto" style="max-width: 900px;">
        <div>
            <h2 class="fw-bold text-dark mb-0 fs-4">Ficha de Artículo (SKU)</h2>
            <ol class="breadcrumb mb-0 mt-1 fs-7">
                <li class="breadcrumb-item"><a href="{{ route('producto-variantes.index') }}" class="text-decoration-none text-muted">Variantes</a></li>
                <li class="breadcrumb-item active fw-medium text-dark">{{ $productoVariante->codigo_variante }}</li>
            </ol>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('producto-variantes.index') }}" class="btn btn-outline-secondary fw-medium shadow-sm">
                <i class="fas fa-arrow-left me-2"></i>Volver
            </a>
            @can('gestionar_productos')
                <a href="{{ route('producto-variantes.edit', $productoVariante) }}" class="btn btn-primary shadow-sm fw-medium">
                    <i class="fas fa-edit me-2"></i>Editar Variante
                </a>
            @endcan
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 mx-auto" style="max-width: 900px;">
        <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <i class="fas fa-barcode fs-2 text-muted opacity-50"></i>
                <div>
                    <h4 class="mb-0 fw-bold text-dark font-monospace">{{ $productoVariante->codigo_variante }}</h4>
                    <span class="text-muted small">{{ $producto?->nombre ?? 'Producto desvinculado' }}</span>
                </div>
            </div>
            <div>
                @if($estadoActivo)
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-2">Operativo</span>
                @else
                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-2">Inactivo</span>
                @endif
            </div>
        </div>

        <div class="card-body p-4 p-md-5">
            <div class="row g-5">
                
                <!-- Columna Datos del Producto -->
                <div class="col-lg-7">
                    <h6 class="text-uppercase text-secondary fw-bold mb-3 small tracking-wide">Especificaciones Técnicas</h6>
                    
                    <ul class="list-group list-group-flush border-bottom mb-4">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                            <span class="text-muted fw-medium">Marca Registrada</span>
                            <span class="fw-bold text-dark">{{ $marca?->nombre ?? 'Genérica' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                            <span class="text-muted fw-medium">Categoría</span>
                            <span class="fw-bold text-dark">{{ $producto ? ucfirst(strtolower($producto->tipo_producto->value)) : 'N/A' }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3">
                            <span class="text-muted fw-medium">Talla Asignada</span>
                            <span class="badge bg-light text-dark border px-3 py-2 fs-6">
                                {{ optional($productoVariante->talla)->codigo ?? '-' }} | {{ optional($productoVariante->talla)->nombre ?? 'Única' }}
                            </span>
                        </li>
                    </ul>

                    @if($productoVariante->stock_actual <= $productoVariante->stock_minimo)
                        <div class="alert alert-danger bg-danger bg-opacity-10 border-0 d-flex align-items-center rounded-3 mb-0">
                            <i class="fas fa-exclamation-triangle fs-4 text-danger me-3"></i>
                            <div>
                                <strong class="d-block text-danger">Stock Crítico o Agotado</strong>
                                <span class="small text-danger opacity-75">Este artículo requiere reabastecimiento inmediato para el punto de venta.</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Columna Trazabilidad y Stock -->
                <div class="col-lg-5">
                    <div class="bg-light rounded-3 p-4 border h-100">
                        <h6 class="text-uppercase text-secondary fw-bold mb-3 small tracking-wide">Métricas de Stock</h6>
                        
                        <div class="d-flex justify-content-between mb-4">
                            <div>
                                <div class="small text-muted fw-bold mb-1">Stock Actual</div>
                                <h2 class="fw-bold mb-0 {{ $productoVariante->stock_actual <= $productoVariante->stock_minimo ? 'text-danger' : 'text-primary' }}">
                                    {{ number_format((float) $productoVariante->stock_actual, 0) }}
                                </h2>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted fw-bold mb-1">Stock Mínimo</div>
                                <h3 class="fw-bold mb-0 text-secondary opacity-75">
                                    {{ number_format((float) $productoVariante->stock_minimo, 0) }}
                                </h3>
                            </div>
                        </div>
                        
                        <hr class="text-secondary opacity-25">

                        <h6 class="text-uppercase text-secondary fw-bold mb-3 mt-4 small tracking-wide">Auditoría del Sistema</h6>
                        <div class="small text-muted mb-2 d-flex justify-content-between">
                            <span class="fw-medium">Creado el:</span>
                            <span class="text-dark">{{ $productoVariante->created_at?->format('d/m/Y H:i') ?? 'N/D' }}</span>
                        </div>
                        <div class="small text-muted d-flex justify-content-between">
                            <span class="fw-medium">Últ. Movimiento:</span>
                            <span class="text-dark">{{ $productoVariante->updated_at?->format('d/m/Y H:i') ?? 'N/D' }}</span>
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>
@endsection