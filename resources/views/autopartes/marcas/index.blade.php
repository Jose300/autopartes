@extends('layouts.app')
@section('title', 'Marcas')
@section('content')
<div x-data="marcasApp()">
    <div class="page-header d-print-none mb-3">
        <div class="row align-items-center">
            <div class="col"><h2 class="page-title">Marcas de Repuestos y Vehículos</h2></div>
            <div class="col-auto">
                <button type="button" class="btn btn-success shadow-sm" @click="abrirNuevo()">
                    <i class="ti ti-plus me-1"></i> Nueva Marca
                </button>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" data-ajax-table>
        <div class="card-body border-bottom py-3">
            <form method="GET" data-ajax-filter class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre...">
                </div>
                <div class="col-md-3">
                    <select name="tipo" class="form-select">
                        <option value="">Todos los tipos</option>
                        <option value="ambos" @selected(request('tipo') === 'ambos')>Ambos</option>
                        <option value="repuesto" @selected(request('tipo') === 'repuesto')>Repuesto</option>
                        <option value="vehiculo" @selected(request('tipo') === 'vehiculo')>Vehículo</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="ti ti-search me-1"></i> Filtrar</button>
                    <a href="{{ route('autopartes.marcas.index') }}" class="btn btn-danger"><i class="ti ti-x me-1"></i> Limpiar</a>
                </div>
            </form>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-vcenter card-table datatable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tipo</th>
                        <th>Repuestos</th>
                        <th>Estado</th>
                        <th class="w-1">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($marcas as $marca)
                    <tr>
                        <td class="fw-bold">{{ $marca->nombre }}</td>
                        <td><span class="badge bg-indigo-lt text-uppercase">{{ $marca->tipo }}</span></td>
                        <td><span class="badge bg-azure-lt">{{ $marca->repuestos_count }}</span></td>
                        <td><span class="badge {{ $marca->estado ? 'bg-success-lt' : 'bg-danger-lt' }}">{{ $marca->estado ? 'Activo' : 'Inactivo' }}</span></td>
                        <td>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-icon btn-primary-lt rounded-2" title="Editar"
                                    @click="editar({{ $marca->id }}, @js($marca->nombre), @js($marca->tipo), {{ $marca->estado ? 'true' : 'false' }})">
                                    <i class="ti ti-edit"></i>
                                </button>
                                <form action="{{ route('autopartes.marcas.destroy', $marca) }}" method="POST" class="d-inline form-eliminar">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-icon btn-danger rounded-2" title="Eliminar"><i class="ti ti-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No hay marcas registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-show="open" x-cloak @keydown.escape.window="open = false"
         class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
         style="display: flex; z-index: 1055; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px);"
         x-transition.opacity.duration.200ms>
        <div class="bg-white rounded-4 shadow-lg w-100 mx-auto overflow-hidden" style="max-width: 520px; margin-top: 5vh;" @click.away="open = false">
            <form method="POST" :action="actionUrl">
                @csrf
                <input type="hidden" name="_method" :value="isEdit ? 'PUT' : 'POST'">
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-pink-lt text-pink rounded-3"><i class="ti ti-tag"></i></span>
                        <h5 class="mb-0 fw-bold" x-text="isEdit ? 'Editar Marca' : 'Nueva Marca'"></h5>
                    </div>
                    <button type="button" class="btn-close" @click="open = false"></button>
                </div>
                <div class="p-4">
                    <div class="mb-3">
                        <label class="form-label required">Nombre</label>
                        <input type="text" name="nombre" x-model="form.nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required">Tipo</label>
                        <select name="tipo" x-model="form.tipo" class="form-select" required>
                            <option value="ambos">Ambos (Vehículo y Repuesto)</option>
                            <option value="repuesto">Repuesto</option>
                            <option value="vehiculo">Vehículo</option>
                        </select>
                    </div>
                    <label class="form-check">
                        <input class="form-check-input" type="checkbox" name="estado" value="1" x-model="form.estado">
                        <span class="form-check-label">Activo</span>
                    </label>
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
function marcasApp() {
    return {
        open: false, isEdit: false, actionUrl: "{{ route('autopartes.marcas.store') }}",
        form: { nombre: '', tipo: 'ambos', estado: true },
        abrirNuevo() { this.isEdit = false; this.actionUrl = "{{ route('autopartes.marcas.store') }}"; this.form = { nombre: '', tipo: 'ambos', estado: true }; this.open = true; },
        editar(id, nombre, tipo, estado) { this.isEdit = true; this.actionUrl = "{{ url('autopartes/marcas') }}/" + id; this.form = { nombre, tipo, estado }; this.open = true; }
    };
}
document.querySelectorAll('.form-eliminar').forEach(f => {
    f.addEventListener('submit', e => { e.preventDefault(); Swal.fire({ title: '¿Eliminar registro?', text: 'Esta acción no se puede deshacer.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Confirmar', cancelButtonText: 'Cancelar', confirmButtonColor: '#2fb344', cancelButtonColor: '#d63939' }).then(r => { if (r.isConfirmed) f.submit(); }); });
});
</script>
@endpush
