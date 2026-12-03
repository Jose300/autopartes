@extends('layouts.app')
@section('title', 'Compras / Entradas')
@section('content')
<div x-data="comprasApp()">
    <div class="page-header d-print-none mb-3">
        <div class="row align-items-center">
            <div class="col"><h2 class="page-title">Compras / Entradas de Inventario</h2></div>
            <div class="col-auto">
                <button type="button" class="btn btn-success shadow-sm" @click="abrirNuevo()">
                    <i class="ti ti-plus me-1"></i> Registrar Compra
                </button>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" data-ajax-table>
        <div class="card-body border-bottom py-3">
            <form method="GET" data-ajax-filter class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por N° factura o proveedor...">
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="ti ti-search me-1"></i> Filtrar</button>
                    <a href="{{ route('autopartes.compras.index') }}" class="btn btn-danger"><i class="ti ti-x me-1"></i> Limpiar</a>
                </div>
            </form>
        </div>
        <div class="table-responsive p-3">
            <table class="table table-vcenter card-table datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Factura</th>
                        <th>Proveedor</th>
                        <th>Items</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th class="w-1">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($compras as $c)
                    <tr>
                        <td>{{ $c->id }}</td>
                        <td>{{ $c->fecha->format('d/m/Y') }}</td>
                        <td class="font-monospace">{{ $c->numero_factura ?? '—' }}</td>
                        <td class="fw-bold">{{ $c->proveedor->nombre ?? '—' }}</td>
                        <td>{{ $c->detalles->count() }}</td>
                        <td class="text-end fw-bold">${{ number_format($c->total, 2) }}</td>
                        <td><span class="badge bg-success-lt text-uppercase">{{ $c->estado }}</span></td>
                        <td>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-icon btn-info-lt rounded-2" title="Ver Detalle"
                                    @click="verDetalle(@js([
                                        'id' => $c->id,
                                        'factura' => $c->numero_factura ?? '—',
                                        'fecha' => $c->fecha->format('d/m/Y'),
                                        'proveedor' => $c->proveedor->nombre ?? '—',
                                        'estado' => strtoupper($c->estado),
                                        'total' => number_format($c->total, 2),
                                        'items' => $c->detalles->map(fn($d) => [
                                            'repuesto' => ($d->repuesto->codigo ?? '') . ' - ' . ($d->repuesto->nombre ?? '—'),
                                            'cantidad' => $d->cantidad,
                                            'precio' => number_format($d->precio_unitario, 2),
                                            'subtotal' => number_format($d->subtotal, 2),
                                        ])->values(),
                                    ]))">
                                    <i class="ti ti-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-primary-lt rounded-2" title="Editar"
                                    @click="editar({{ $c->id }}, {{ $c->proveedor_id }}, @js($c->numero_factura), @js($c->fecha->format('Y-m-d')), @js($c->detalles->map(fn($d) => ['repuesto_id' => $d->repuesto_id, 'cantidad' => $d->cantidad, 'precio' => (float) $d->precio_unitario])->values()))">
                                    <i class="ti ti-edit"></i>
                                </button>
                                <form action="{{ route('autopartes.compras.destroy', $c) }}" method="POST" class="d-inline form-eliminar">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-icon btn-danger rounded-2" title="Eliminar"><i class="ti ti-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">No hay compras registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Registrar / Editar Compra --}}
    <div x-show="open" x-cloak @keydown.escape.window="open = false"
         class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
         style="display: flex; z-index: 1055; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px);"
         x-transition.opacity.duration.200ms>
        <div class="bg-white rounded-4 shadow-lg w-100 mx-auto overflow-hidden" style="max-width: 820px; margin-top: 5vh;" @click.away="open = false">
            <form method="POST" :action="actionUrl">
                @csrf
                <input type="hidden" name="_method" :value="isEdit ? 'PUT' : 'POST'">
                <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm bg-info-lt text-info rounded-3"><i class="ti ti-truck-delivery"></i></span>
                        <div>
                            <h5 class="mb-0 fw-bold" x-text="isEdit ? 'Editar Compra' : 'Registrar Compra'"></h5>
                            <div class="text-muted small">Ingreso automático al inventario y actualización de costo</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" @click="open = false"></button>
                </div>

                <div class="p-4" style="max-height: 70vh; overflow-y: auto;">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label required">Proveedor</label>
                            <select name="proveedor_id" x-model="form.proveedor_id" class="form-select" required>
                                @foreach($proveedores as $p)<option value="{{ $p->id }}">{{ $p->nombre }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">N° Factura</label>
                            <input type="text" name="numero_factura" x-model="form.numero_factura" class="form-control" placeholder="FAC-0001">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required">Fecha</label>
                            <input type="date" name="fecha" x-model="form.fecha" class="form-control" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 pt-2 border-top">
                        <h6 class="mb-0 fw-bold text-uppercase text-muted small">Repuestos a Ingresar</h6>
                        <button type="button" class="btn btn-sm btn-success" @click="agregarItem()">
                            <i class="ti ti-plus me-1"></i> Agregar Repuesto
                        </button>
                    </div>

                    <div class="row g-2 px-2 mt-3 mb-3 text-muted small fw-bold align-items-center">
                        <div class="col-md-5">Repuesto</div>
                        <div class="col-md-2">Cantidad</div>
                        <div class="col-md-2">Costo Unit. ($)</div>
                        <div class="col-md-2 text-end">Subtotal</div>
                        <div class="col-md-1"></div>
                    </div>

                    <div class="d-flex flex-column gap-2 mb-3">
                        <template x-for="(item, idx) in items" :key="item.key">
                            <div class="row g-2 align-items-center bg-light p-2 rounded-3 border">
                                <div class="col-md-5">
                                    <select :name="`items[${idx}][repuesto_id]`" x-model="item.repuesto_id" class="form-select form-select-sm" required>
                                        <option value="">Seleccione un repuesto...</option>
                                        @foreach($repuestos as $r)
                                            <option value="{{ $r->id }}">{{ $r->codigo }} - {{ $r->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" :name="`items[${idx}][cantidad]`" x-model.number="item.cantidad" min="1" class="form-control form-control-sm" placeholder="Cant." required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" :name="`items[${idx}][precio_unitario]`" x-model.number="item.precio" min="0" class="form-control form-control-sm" placeholder="Costo" required>
                                </div>
                                <div class="col-md-2 text-end fw-bold text-dark small" x-text="'$' + ((Number(item.cantidad || 0) * Number(item.precio || 0)).toFixed(2))"></div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-sm btn-danger" @click="eliminarItem(idx)" x-show="items.length > 1">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="bg-light rounded-3 p-3 border d-flex justify-content-end">
                        <div class="text-end">
                            <div class="text-muted small">Total Compra</div>
                            <div class="fs-3 fw-bold text-success" x-text="'$' + total.toFixed(2)"></div>
                        </div>
                    </div>
                </div>

                <div class="px-4 py-3 border-top bg-light d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-danger" @click="open = false">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="ti ti-check me-1"></i> Confirmar Compra</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Ver Detalle --}}
    <div x-show="openDetalle" x-cloak @keydown.escape.window="openDetalle = false"
         class="position-fixed top-0 start-0 w-100 h-100 align-items-center justify-content-center p-3"
         style="display: flex; z-index: 1055; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px);"
         x-transition.opacity.duration.200ms>
        <div class="bg-white rounded-4 shadow-lg w-100 mx-auto overflow-hidden" style="max-width: 680px; margin-top: 5vh;" @click.away="openDetalle = false">
            <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between bg-light">
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar avatar-sm bg-info-lt text-info rounded-3"><i class="ti ti-eye"></i></span>
                    <div>
                        <h5 class="mb-0 fw-bold" x-text="'Detalle de Compra #' + (detalle.id || '')"></h5>
                        <div class="text-muted small" x-text="(detalle.proveedor || '') + ' • ' + (detalle.fecha || '')"></div>
                    </div>
                </div>
                <button type="button" class="btn-close" @click="openDetalle = false"></button>
            </div>
            <div class="p-4">
                <div class="row g-2 mb-3 small">
                    <div class="col-4"><span class="text-muted">N° Factura:</span> <strong class="font-monospace" x-text="detalle.factura"></strong></div>
                    <div class="col-4"><span class="text-muted">Estado:</span> <span class="badge bg-success-lt" x-text="detalle.estado"></span></div>
                    <div class="col-4 text-end"><span class="text-muted">Total:</span> <strong class="text-success fs-4" x-text="'$' + (detalle.total || '0.00')"></strong></div>
                </div>
                <div class="table-responsive border rounded-3">
                    <table class="table table-sm table-vcenter mb-0">
                        <thead class="bg-light">
                            <tr><th>Repuesto</th><th class="text-center">Cant.</th><th class="text-end">Costo Unit.</th><th class="text-end">Subtotal</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="(it, i) in (detalle.items || [])" :key="i">
                                <tr>
                                    <td x-text="it.repuesto"></td>
                                    <td class="text-center" x-text="it.cantidad"></td>
                                    <td class="text-end" x-text="'$' + it.precio"></td>
                                    <td class="text-end fw-bold" x-text="'$' + it.subtotal"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="px-4 py-3 border-top bg-light d-flex justify-content-end">
                <button type="button" class="btn btn-danger" @click="openDetalle = false">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function comprasApp() {
    const defProv = @json($proveedores->first()->id ?? '');
    return {
        open: false,
        openDetalle: false,
        detalle: {},
        isEdit: false,
        actionUrl: "{{ route('autopartes.compras.store') }}",
        form: { proveedor_id: defProv, numero_factura: '', fecha: "{{ date('Y-m-d') }}" },
        items: [{ key: Date.now(), repuesto_id: '', cantidad: 1, precio: 0 }],
        get total() {
            return this.items.reduce((s, i) => s + (Number(i.cantidad || 0) * Number(i.precio || 0)), 0);
        },
        abrirNuevo() {
            this.isEdit = false;
            this.actionUrl = "{{ route('autopartes.compras.store') }}";
            this.form = { proveedor_id: defProv, numero_factura: '', fecha: "{{ date('Y-m-d') }}" };
            this.items = [{ key: Date.now(), repuesto_id: '', cantidad: 1, precio: 0 }];
            this.open = true;
        },
        editar(id, proveedor_id, numero_factura, fecha, detalles) {
            this.isEdit = true;
            this.actionUrl = "{{ url('autopartes/compras') }}/" + id;
            this.form = { proveedor_id, numero_factura: numero_factura || '', fecha };
            this.items = (detalles && detalles.length)
                ? detalles.map((d, i) => ({ key: Date.now() + i, repuesto_id: d.repuesto_id, cantidad: d.cantidad, precio: d.precio }))
                : [{ key: Date.now(), repuesto_id: '', cantidad: 1, precio: 0 }];
            this.open = true;
        },
        verDetalle(data) {
            this.detalle = data;
            this.openDetalle = true;
        },
        agregarItem() {
            this.items.push({ key: Date.now() + Math.random(), repuesto_id: '', cantidad: 1, precio: 0 });
        },
        eliminarItem(idx) {
            this.items.splice(idx, 1);
        }
    };
}
document.querySelectorAll('.form-eliminar').forEach(f => {
    f.addEventListener('submit', e => {
        e.preventDefault();
        Swal.fire({
            title: '¿Eliminar compra?',
            text: 'Se revertirá el stock ingresado en esta compra.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Confirmar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#0CBA00',
            cancelButtonColor: '#FF2B00'
        }).then(r => { if (r.isConfirmed) f.submit(); });
    });
});
</script>
@endpush
