@extends('layouts.app')
@section('title', 'Categorías de Repuestos')
@section('content')
<div x-data="categoriasApp()">
    <div class="page-header d-print-none mb-3">
        <div class="row align-items-center">
            <div class="col"><h2 class="page-title">Categorías de Repuestos</h2></div>
            <div class="col-auto">
                <button type="button" class="btn btn-success shadow-sm" @click="abrirNuevo()">
                    <i class="ti ti-plus me-1"></i> Nueva Categoría
                </button>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" data-ajax-table>
        <div class="card-body border-bottom py-3">
            <form method="GET" data-ajax-filter class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre o descripción...">
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="ti ti-search me-1"></i> Filtrar</button>
                    <a href="{{ route('autopartes.categorias.index') }}" class="btn btn-danger"><i class="ti ti-x me-1"></i> Limpiar</a>
                </div>
            </form>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-vcenter card-table datatable">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Repuestos</th>
                        <th>Estado</th>
                        <th class="w-1">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categorias as $cat)
                    <tr>
                        <td class="fw-bold">{{ $cat->nombre }}</td>
                        <td class="text-muted">{{ $cat->descripcion ?? '—' }}</td>
                        <td><span class="badge bg-azure-lt">{{ $cat->repuestos_count }}</span></td>
                        <td><span class="badge {{ $cat->estado ? 'bg-success-lt' : 'bg-danger-lt' }}">{{ $cat->estado ? 'Activo' : 'Inactivo' }}</span></td>
                        <td>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-icon btn-primary-lt rounded-2" title="Editar"
                                    @click="editar({{ $cat->id }}, @js($cat->nombre), @js($cat->descripcion), {{ $cat->estado ? 'true' : 'false' }})">
                                    <i class="ti ti-edit"></i>
                                </button>
                                <form action="{{ route('autopartes.categorias.destroy', $cat) }}" method="POST" class="d-inline form-eliminar">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-icon btn-danger rounded-2" title="Eliminar"><i class="ti ti-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No hay categorías registradas.</td></tr>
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
                        <span class="avatar avatar-sm bg-cyan-lt text-cyan rounded-3"><i class="ti ti-category"></i></span>
                        <h5 class="mb-0 fw-bold" x-text="isEdit ? 'Editar Categoría' : 'Nueva Categoría'"></h5>
                    </div>
                    <button type="button" class="btn-close" @click="open = false"></button>
                </div>
                <div class="p-4">
                    <div class="mb-3">
                        <label class="form-label required">Nombre</label>
                        <input type="text" name="nombre" x-model="form.nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <input type="text" name="descripcion" x-model="form.descripcion" class="form-control">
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
function categoriasApp() {
    return {
        open: false, isEdit: false, actionUrl: "{{ route('autopartes.categorias.store') }}",
        form: { nombre: '', descripcion: '', estado: true },
        abrirNuevo() { this.isEdit = false; this.actionUrl = "{{ route('autopartes.categorias.store') }}"; this.form = { nombre: '', descripcion: '', estado: true }; this.open = true; },
        editar(id, nombre, descripcion, estado) { this.isEdit = true; this.actionUrl = "{{ url('autopartes/categorias') }}/" + id; this.form = { nombre, descripcion: descripcion || '', estado }; this.open = true; }
    };
}
document.querySelectorAll('.form-eliminar').forEach(f => {
    f.addEventListener('submit', e => { e.preventDefault(); Swal.fire({ title: '¿Eliminar registro?', text: 'Esta acción no se puede deshacer.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Confirmar', cancelButtonText: 'Cancelar', confirmButtonColor: '#2fb344', cancelButtonColor: '#d63939' }).then(r => { if (r.isConfirmed) f.submit(); }); });
});
</script>
@endpush
