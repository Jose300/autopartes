@extends('layouts.app')
@section('title', 'Inventario de Repuestos')
@section('content')
<div x-data="repuestosApp()">
    <div class="page-header d-print-none mb-3">
        <div class="row align-items-center">
            <div class="col"><h2 class="page-title">Inventario de Repuestos</h2></div>
            <div class="col-auto">
                <button type="button" class="btn btn-success shadow-sm" @click="abrirNuevo()">
                    <i class="ti ti-plus me-1"></i> Nuevo Repuesto
                </button>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" data-ajax-table>
        <div class="card-body border-bottom py-3">
            <form method="GET" data-ajax-filter class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por código, nombre o aplicación...">
                </div>
                <div class="col-md-3">
                    <select name="categoria_id" class="form-select">
                        <option value="">Todas las categorías</option>
                        @foreach($categorias as $cat)
                            <option value="{{ $cat->id }}" @selected(request('categoria_id') == $cat->id)>{{ $cat->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="bajo_stock" value="1" @checked(request('bajo_stock'))>
                        <span class="form-check-label">Solo bajo stock</span>
                    </label>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="ti ti-search me-1"></i> Filtrar</button>
                    <a href="{{ route('autopartes.repuestos.index') }}" class="btn btn-danger"><i class="ti ti-x me-1"></i> Limpiar</a>
                </div>
            </form>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-vcenter card-table datatable">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Repuesto</th>
                        <th>Categoría / Marca</th>
                        <th>Ubicación</th>
                        <th class="text-end">Compra</th>
                        <th class="text-end">Venta</th>
                        <th class="text-center">Stock</th>
                        <th class="w-1">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($repuestos as $rep)
                    <tr>
                        <td class="font-monospace fw-bold">{{ $rep->codigo }}</td>
                        <td>
                            <div class="fw-bold">{{ $rep->nombre }}</div>
                            @if($rep->aplicacion)<div class="text-muted small">{{ $rep->aplicacion }}</div>@endif
                        </td>
                        <td>
                            <span class="badge bg-azure-lt">{{ $rep->categoria->nombre ?? '—' }}</span>
                            <span class="badge bg-indigo-lt">{{ $rep->marca->nombre ?? '—' }}</span>
                        </td>
                        <td>{{ $rep->ubicacion ?? '—' }}</td>
                        <td class="text-end">${{ number_format($rep->precio_compra, 2) }}</td>
                        <td class="text-end fw-bold">${{ number_format($rep->precio_venta, 2) }}</td>
                        <td class="text-center">
                            <span class="badge {{ $rep->stock <= $rep->stock_minimo ? 'bg-danger-lt' : 'bg-success-lt' }}">{{ $rep->stock }}</span>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-icon btn-primary-lt rounded-2" title="Editar"
                                    @click="editar({{ $rep->id }}, @js($rep->codigo), @js($rep->nombre), @js($rep->aplicacion), {{ $rep->categoria_id }}, {{ $rep->marca_id }}, @js($rep->ubicacion), {{ $rep->precio_compra }}, {{ $rep->precio_venta }}, {{ $rep->stock }}, {{ $rep->stock_minimo }}, {{ $rep->estado ? 'true' : 'false' }})">
                                    <i class="ti ti-edit"></i>
                                </button>
                                <form action="{{ route('autopartes.repuestos.destroy', $rep) }}" method="POST" class="d-inline form-eliminar">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-icon btn-danger rounded-2" title="Eliminar"><i class="ti ti-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No hay repuestos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="open" x-cloak @keydown.escape.window="open = false"
         class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
         style="display: flex; z-index: 1055; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px);"
         x-transition.opacity.duration.200ms>
        <div class="bg-white rounded-4 shadow-lg w-100 mx-auto overflow-hidden" style="max-width: 780px; margin-top: 5vh;" @click.away="open = false">
            <form method="POST" :action="actionUrl">
                @csrf
                <input type="hidden" name="_method" :value="isEdit ? 'PUT' : 'POST'">
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-primary-lt text-primary rounded-3"><i class="ti ti-package"></i></span>
                        <h5 class="mb-0 fw-bold" x-text="isEdit ? 'Editar Repuesto' : 'Nuevo Repuesto'"></h5>
                    </div>
                    <button type="button" class="btn-close" @click="open = false"></button>
                </div>
                <div class="p-4" style="max-height: 70vh; overflow-y: auto;">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label required">Código / SKU</label>
                            <input type="text" name="codigo" x-model="form.codigo" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label required">Nombre del Repuesto</label>
                            <input type="text" name="nombre" x-model="form.nombre" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Categoría</label>
                            <select name="categoria_id" x-model="form.categoria_id" class="form-select" required>
                                @foreach($categorias as $cat)<option value="{{ $cat->id }}">{{ $cat->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required">Marca</label>
                            <select name="marca_id" x-model="form.marca_id" class="form-select" required>
                                @foreach($marcas as $marca)<option value="{{ $marca->id }}">{{ $marca->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Aplicación / Vehículos Compatibles</label>
                            <input type="text" name="aplicacion" x-model="form.aplicacion" class="form-control" placeholder="Ej: Toyota Corolla 2015-2020">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ubicación</label>
                            <input type="text" name="ubicacion" x-model="form.ubicacion" class="form-control" placeholder="Ej: Pasillo A-3">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required">Precio Compra</label>
                            <input type="number" step="0.01" name="precio_compra" x-model="form.precio_compra" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required">Precio Venta</label>
                            <input type="number" step="0.01" name="precio_venta" x-model="form.precio_venta" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required">Stock Actual</label>
                            <input type="number" name="stock" x-model="form.stock" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required">Stock Mínimo</label>
                            <input type="number" name="stock_minimo" x-model="form.stock_minimo" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="estado" value="1" x-model="form.estado">
                                <span class="form-check-label">Activo</span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 border-top bg-light d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-danger" @click="open = false">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="ti ti-check me-1"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function repuestosApp() {
    const defCat = @json($categorias->first()->id ?? '');
    const defMarca = @json($marcas->first()->id ?? '');
    return {
        open: false, isEdit: false, actionUrl: "{{ route('autopartes.repuestos.store') }}",
        form: { codigo: '', nombre: '', aplicacion: '', categoria_id: defCat, marca_id: defMarca, ubicacion: '', precio_compra: 0, precio_venta: 0, stock: 0, stock_minimo: 5, estado: true },
        abrirNuevo() { this.isEdit = false; this.actionUrl = "{{ route('autopartes.repuestos.store') }}"; this.form = { codigo: '', nombre: '', aplicacion: '', categoria_id: defCat, marca_id: defMarca, ubicacion: '', precio_compra: 0, precio_venta: 0, stock: 0, stock_minimo: 5, estado: true }; this.open = true; },
        editar(id, codigo, nombre, aplicacion, categoria_id, marca_id, ubicacion, precio_compra, precio_venta, stock, stock_minimo, estado) {
            this.isEdit = true; this.actionUrl = "{{ url('autopartes/repuestos') }}/" + id;
            this.form = { codigo, nombre, aplicacion: aplicacion || '', categoria_id, marca_id, ubicacion: ubicacion || '', precio_compra, precio_venta, stock, stock_minimo, estado };
            this.open = true;
        }
    };
}
document.querySelectorAll('.form-eliminar').forEach(f => {
    f.addEventListener('submit', e => { e.preventDefault(); Swal.fire({ title: '¿Eliminar repuesto?', text: 'Esta acción no se puede deshacer.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Confirmar', cancelButtonText: 'Cancelar', confirmButtonColor: '#2fb344', cancelButtonColor: '#d63939' }).then(r => { if (r.isConfirmed) f.submit(); }); });
});
</script>
@endpush
