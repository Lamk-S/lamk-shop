@extends('layouts.app')
@section('title', 'Variantes y SKUs')

@section('content')
<div class="container-fluid px-3 px-md-4 py-4">
    <!-- Encabezado -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-0 fs-4">Gestión de SKUs y Tallas</h2>
            <ol class="breadcrumb mb-0 mt-1 fs-7">
                <li class="breadcrumb-item"><a href="{{ route('panel') }}" class="text-decoration-none text-muted">Inicio</a></li>
                <li class="breadcrumb-item"><a href="{{ route('productos.index') }}" class="text-decoration-none text-muted">Catálogo</a></li>
                <li class="breadcrumb-item active fw-medium text-dark">Variantes</li>
            </ol>
        </div>

        @can('gestionar_productos')
            <div class="d-flex gap-2">
                <a href="{{ route('productos.index') }}" class="btn btn-outline-secondary fw-medium shadow-sm">
                    <i class="fas fa-boxes-stacked me-2"></i>Ver Productos
                </a>
                <a href="{{ route('producto-variantes.create') }}" class="btn btn-primary fw-medium shadow-sm">
                    <i class="fas fa-plus me-2"></i>Nueva Variante
                </a>
            </div>
        @endcan
    </div>

    <!-- Panel de Filtros -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('producto-variantes.index') }}" id="filtro-variantes-form" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="q" class="form-label small fw-bold text-muted mb-1 text-uppercase">Búsqueda rápida</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fas fa-barcode text-muted"></i></span>
                        <input type="search" name="q" id="q" class="form-control border-start-0 ps-0" value="{{ request('q') }}" placeholder="SKU o Modelo...">
                    </div>
                </div>

                <div class="col-12 col-md-3">
                    <label for="producto_id" class="form-label small fw-bold text-muted mb-1 text-uppercase">Producto Base</label>
                    <select name="producto_id" id="producto_id" class="form-control selectpicker border" data-live-search="true" data-size="6" title="Todos los modelos...">
                        <option value="">Todos los modelos...</option>
                        @foreach($productos as $producto)
                            <option value="{{ $producto->id }}" @selected((string) request('producto_id') === (string) $producto->id)>
                                {{ $producto->codigo }} - {{ $producto->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="talla_id" class="form-label small fw-bold text-muted mb-1 text-uppercase">Talla</label>
                    <select name="talla_id" id="talla_id" class="form-control selectpicker border" data-live-search="true" data-size="6" title="Todas...">
                        <option value="">Todas...</option>
                        @foreach($tallas as $talla)
                            <option value="{{ $talla->id }}" @selected((string) request('talla_id') === (string) $talla->id)>
                                {{ $talla->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="estado" class="form-label small fw-bold text-muted mb-1 text-uppercase">Estado</label>
                    <select name="estado" id="estado" class="form-select" onchange="this.form.submit()">
                        <option value="">Todos</option>
                        <option value="activo" @selected(request('estado') === 'activo')>Activos</option>
                        <option value="inactivo" @selected(request('estado') === 'inactivo')>Inactivos</option>
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1 fw-medium"><i class="fas fa-search me-1"></i> Buscar</button>
                    <a href="{{ route('producto-variantes.index') }}" class="btn btn-light border" title="Limpiar Filtros"><i class="fas fa-eraser"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla Plana con Agrupación Visual (Árbol) -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4 text-muted small text-uppercase fw-bold" style="min-width: 250px;">Producto / Modelo</th>
                        <th class="text-muted small text-uppercase fw-bold">SKU</th>
                        <th class="text-muted small text-uppercase fw-bold">Talla</th>
                        <th class="text-end text-muted small text-uppercase fw-bold">Stock Real</th>
                        <th class="text-center text-muted small text-uppercase fw-bold">Estado</th>
                        @canany(['gestionar_productos', 'ver_productos'])
                            <th class="text-end pe-4 text-muted small text-uppercase fw-bold">Acciones</th>
                        @endcanany
                    </tr>
                </thead>
                <tbody>
                    <!-- Agrupamos en Blade para aplicar el efecto visual, respetando la paginación -->
                    @forelse($variantes->groupBy('producto_id') as $productoId => $grupoVariantes)
                        @php
                            $productoBase = $grupoVariantes->first()->producto;
                        @endphp

                        @foreach($grupoVariantes as $index => $item)
                            <tr>
                                <!-- Columna 1: Producto (Solo se muestra detallado en la fila índice 0 del grupo) -->
                                <td class="ps-4 py-3 border-end border-light">
                                    @if($index === 0)
                                        <div class="fw-bold text-dark text-wrap" style="max-width: 320px; line-height: 1.2;">
                                            {{ $productoBase?->nombre ?? 'Producto sin vincular' }}
                                        </div>
                                        <div class="small text-muted mt-1">
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1">{{ $productoBase?->codigo ?? 'N/A' }}</span>
                                            <span class="ms-1"><i class="fas fa-tag me-1 opacity-50"></i>{{ $productoBase?->marca?->nombre ?? 'Genérica' }}</span>
                                        </div>
                                    @else
                                        <!-- Conector visual para las tallas hijas -->
                                        <div class="d-flex align-items-center ps-3">
                                            <i class="fas fa-level-up-alt fa-rotate-90 text-muted me-3 opacity-25" style="font-size: 1.2rem;"></i>
                                            <span class="small text-muted fw-medium font-monospace opacity-75">{{ $productoBase?->codigo ?? '' }}</span>
                                        </div>
                                    @endif
                                </td>
                                
                                <!-- Columna 2: SKU Variante -->
                                <td class="py-3">
                                    <span class="font-monospace text-dark fw-bold bg-light px-2 py-1 border rounded-2">{{ $item->codigo_variante }}</span>
                                </td>

                                <!-- Columna 3: Talla -->
                                <td class="py-3">
                                    <span class="badge bg-dark bg-opacity-10 text-dark border px-3 py-1 fs-6">
                                        {{ optional($item->talla)->nombre ?? 'Única' }}
                                    </span>
                                </td>

                                <!-- Columna 4: Stock -->
                                <td class="text-end py-3">
                                    <div class="fw-bold fs-6 {{ $item->stock_actual <= $item->stock_minimo ? 'text-danger' : 'text-primary' }}">
                                        {{ number_format((float)$item->stock_actual, 0) }} ud.
                                    </div>
                                    @if($item->stock_actual <= $item->stock_minimo && $item->stock_actual > 0)
                                        <div class="text-warning mt-1" style="font-size: 0.65rem; font-weight: 700;"><i class="fas fa-exclamation-triangle me-1"></i>MÍNIMO</div>
                                    @elseif($item->stock_actual <= 0)
                                        <div class="text-danger mt-1" style="font-size: 0.65rem; font-weight: 700;"><i class="fas fa-times-circle me-1"></i>AGOTADO</div>
                                    @endif
                                </td>

                                <!-- Columna 5: Estado -->
                                <td class="text-center py-3">
                                    @if(!$item->trashed() && (int) $item->estado === 1)
                                        <i class="fas fa-circle text-success small" title="Activo" style="font-size: 0.6rem;"></i> <span class="small text-muted ms-1">Activo</span>
                                    @else
                                        <i class="fas fa-circle text-danger small" title="Inactivo" style="font-size: 0.6rem;"></i> <span class="small text-muted ms-1">Inactivo</span>
                                    @endif
                                </td>

                                <!-- Columna 6: Acciones -->
                                @canany(['gestionar_productos', 'ver_productos'])
                                    <td class="text-end pe-4 py-3">
                                        <div class="btn-group shadow-sm">
                                            <a href="{{ route('producto-variantes.show', $item) }}" class="btn btn-sm btn-light border text-info" title="Ver Detalles"><i class="fas fa-eye"></i></a>
                                            @can('gestionar_productos')
                                                <a href="{{ route('producto-variantes.edit', $item) }}" class="btn btn-sm btn-light border text-primary" title="Editar Stock/Talla"><i class="fas fa-edit"></i></a>
                                                <button type="button" class="btn btn-sm btn-light border btn-confirmar {{ $item->trashed() ? 'text-success' : 'text-danger' }}"
                                                    data-nombre="{{ $item->codigo_variante }}"
                                                    data-accion="{{ $item->trashed() ? 'restaurar' : 'desactivar' }}"
                                                    data-url="{{ $item->trashed() ? route('producto-variantes.restore', $item) : route('producto-variantes.destroy', $item) }}"
                                                    data-metodo="{{ $item->trashed() ? 'PATCH' : 'DELETE' }}">
                                                    <i class="fas {{ $item->trashed() ? 'fa-trash-restore-alt' : 'fa-trash-alt' }}"></i>
                                                </button>
                                            @endcan
                                        </div>
                                    </td>
                                @endcanany
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="6" class="py-5 text-center text-muted">
                                <i class="fas fa-tags fs-1 mb-3 opacity-25"></i>
                                <h6 class="fw-bold text-dark">No hay registros</h6>
                                <p class="small mb-0">No se encontraron SKUs que coincidan con los filtros aplicados.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div class="card-footer bg-white border-top p-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <form method="GET" action="{{ route('producto-variantes.index') }}" class="d-flex align-items-center gap-2 m-0">
                @foreach(request()->except('per_page', 'page') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <span class="small text-muted fw-bold text-uppercase">Filas:</span>
                <select name="per_page" class="form-select form-select-sm border shadow-none font-monospace" style="width: 70px;" onchange="this.form.submit()">
                    @foreach([15, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) request('per_page', $perPage ?? 15) === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <span class="small text-muted ms-2">
                    Viendo {{ $variantes->firstItem() ?? 0 }} a {{ $variantes->lastItem() ?? 0 }} de {{ $variantes->total() }} SKUs
                </span>
            </form>
            <div class="pagination-custom m-0">
                {{ $variantes->withQueryString()->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterForm = document.getElementById('filtro-variantes-form');
        if(filterForm && window.jQuery) {
            $('.selectpicker').on('changed.bs.select', () => filterForm.submit());
        }
    });
</script>
@endpush